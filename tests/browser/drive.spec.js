const { test, expect } = require('@playwright/test');
const { randomBytes } = require('node:crypto');

test('Drive acknowledges every chunk and returns the exact bytes', async ({ request, baseURL }) => {
  test.skip(process.env.SP_DRIVE_TEST !== '1', 'Opt in on a disposable local database');
  expect(['localhost', '127.0.0.1']).toContain(new URL(baseURL).hostname);
  const login = await request.post('api/login.php', {
    data: { email: process.env.SP_MEMBER_EMAIL, password: process.env.SP_MEMBER_PASSWORD },
  });
  const user = await login.json();
  expect(user.ok).toBe(true);
  const headers = { 'X-CSRF-Token': user.csrf };
  const drive = async data => {
    const result = await request.post('api/drive.php', { headers, data });
    expect(result.status()).toBe(200);
    const json = await result.json();
    expect(json.ok).toBe(true);
    return json;
  };
  const folder = 'Upload QA ' + randomBytes(8).toString('hex');
  await drive({ action: 'folder', name: folder });
  const parent = (await drive({ action: 'list' })).items.find(x => x.name === folder).id;
  try {
    const sample = Buffer.from('sample');
    for (const chunks of [[sample], [Buffer.alloc(1048576, 65), sample]]) {
      const original = Buffer.concat(chunks);
      const name = chunks.length + '-parts.txt';
      const token = randomBytes(16).toString('hex');
      let offset = 0;
      for (const buffer of chunks) {
        const response = await request.post('api/drive.php', {
          headers,
          multipart: {
            action: 'upload', name, token, parent: String(parent),
            total: String(original.length), offset: String(offset),
            chunk: { name, mimeType: 'text/plain', buffer },
          },
        });
        expect(response.status()).toBe(200);
        expect((await response.json()).ok).toBe(true);
        offset += buffer.length;
      }
      const saved = (await drive({ action: 'list', parent })).items.filter(x => x.name === name);
      expect(saved).toHaveLength(1);
      const file = await request.get('api/drive.php?action=download&id=' + saved[0].id);
      expect(file.status()).toBe(200);
      expect((await file.body()).equals(original)).toBe(true);
    }
  } finally {
    await drive({ action: 'delete', id: parent });
  }
});
