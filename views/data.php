<div x-show="view==='data'" x-cloak x-data="portalDrive()" class="drive">
  <div class="drive-bar">
    <button :aria-pressed="!all && !shared" @click="browse([],false,false)" :disabled="busy">My files</button>
    <button :aria-pressed="shared" @click="browse([],false,true)" :disabled="busy">Shared with me</button>
    <button x-show="admin" :aria-pressed="all" @click="browse([],true,false)" :disabled="busy">All files</button>
    <span style="flex:1"></span>
    <button x-show="!all && !shared" @click="creating=!creating; $nextTick(()=>$refs.folder.focus())" :disabled="busy">+ New folder</button>
    <button class="primary" x-show="!all && !shared" @click="$refs.files.click()" :disabled="busy">Upload files</button>
    <input hidden type="file" multiple x-ref="files" @change="upload([...$event.target.files]); $event.target.value=''">
  </div>
  <form x-show="creating" class="drive-bar" @submit.prevent="mkdir()">
    <input x-ref="folder" x-model="folder" placeholder="Folder name" aria-label="Folder name" required maxlength="255">
    <button class="primary" :disabled="busy">Create</button>
    <button type="button" @click="creating=false">Cancel</button>
  </form>
  <nav aria-label="Folder path" class="drive-path" x-show="trail.length">
    <button @click="browse([])" :disabled="busy" x-text="shared?'Shared with me':(all?'All files':'My files')"></button>
    <template x-for="(dir,index) in trail" :key="dir.id">
      <button :disabled="busy" @click="browse(trail.slice(0,index+1))" x-text="' / '+dir.name"></button>
    </template>
  </nav>
  <p role="status" x-show="progress" x-text="progress"></p>
  <p role="alert" class="drive-error" x-show="problem" x-text="problem"></p>
  <div class="drive-list" @dragover.prevent @drop.prevent="upload([...$event.dataTransfer.files])">
    <table>
      <thead><tr><th>Name</th><th x-show="admin || shared">Owner</th><th>Added</th><th>Size</th><th x-show="!all && !shared">Actions</th></tr></thead>
      <tbody>
        <template x-for="item in items" :key="item.id">
          <tr>
            <td>
              <button x-show="item.kind==='folder'" :disabled="busy" @click="browse([...trail,item])">
                <svg><use href="#icon-folder"></use></svg><span x-text="item.name"></span>
              </button>
              <a x-show="item.kind==='file'" :href="'api/drive.php?action=download&id='+item.id" download>
                <svg><use href="#icon-download"></use></svg><span x-text="item.name"></span>
              </a>
            </td>
            <td x-show="admin || shared" x-text="item.owner || 'Former user'"></td>
            <td x-text="item.created_at.slice(0,10)"></td>
            <td x-text="item.kind==='folder'?'—':size(item.bytes)"></td>
            <td x-show="!all && !shared">
              <select aria-label="Actions" :disabled="busy" @change="manage(item,$event.target.value); $event.target.value=''">
                <option value="">Actions</option>
                <option value="rename">Rename</option>
                <option value="move">Move</option>
                <option value="share">Share</option>
                <option value="delete">Delete</option>
              </select>
            </td>
          </tr>
        </template>
      </tbody>
    </table>
    <p x-show="!items.length && !busy && !problem" x-text="shared?'No shared items here.':all?'This folder is empty.':'Drop files here or choose Upload files.'"></p>
  </div>
  <dialog class="drive-dialog" x-ref="manageDialog" @cancel="if (busy) $event.preventDefault()">
    <form @submit.prevent="applyChange()">
      <h3 x-text="operation.charAt(0).toUpperCase()+operation.slice(1)+' · '+selected.name"></h3>
      <input x-show="operation==='rename'" aria-label="New name" x-model="newName" maxlength="255">
      <div x-show="operation==='move'">
        <label>Destination
          <select x-model="target" aria-label="Destination">
            <template x-for="dest in folders" :key="dest.id"><option :value="String(dest.id)" x-text="dest.path"></option></template>
          </select>
        </label>
        <p>Moving changes access inherited from folders. Direct shares stay active.</p>
      </div>
      <div x-show="operation==='share'">
        <p>Selected users can view and download this item and its contents. Uncheck a name to remove direct access.</p>
        <input type="search" placeholder="Search users" x-model="search">
        <div class="drive-people">
          <template x-for="person in people.filter(p=>p.name.toLowerCase().includes(search.toLowerCase()))" :key="person.id">
            <label><input type="checkbox" :value="String(person.id)" x-model="recipients"> <span x-text="person.name+' (#'+person.id+')'"></span></label>
          </template>
        </div>
      </div>
      <p x-show="operation==='delete'">Permanently delete this item and everything inside it? This removes access for everyone.</p>
      <p role="alert" class="drive-error" x-show="dialogError" x-text="dialogError"></p>
      <div class="drive-bar">
        <button type="button" @click="$refs.manageDialog.close()" :disabled="busy">Cancel</button>
        <button class="primary" :class="{'danger':operation==='delete'}" :disabled="busy" x-text="operation==='delete'?'Delete permanently':'Save'"></button>
      </div>
    </form>
  </dialog>
  <details x-show="isMasterAdmin" class="drive-tools">
    <summary>Database tools</summary>
    <a href="migrate-versioned.php">Run versioned migrations</a>
    <a href="update-live-db.php">Legacy schema update</a>
  </details>
</div>
<style>
.drive{font-size:13px;color:#20354a;--surface:#fff;--edge:#dce4ec;--raised:#f2f6fa;--accent:#175cd3}
.dark-mode .drive{color:#e3edf7;--surface:#18232e;--edge:#364757;--raised:#223243;--accent:#94c5ff}
.drive-bar,.drive-path{display:flex;align-items:center;gap:6px;flex-wrap:wrap;margin-bottom:12px}
.drive-bar :is(input,button){padding:7px 12px;border:1px solid var(--edge);border-radius:7px;background:var(--surface);font-weight:600}
.drive-bar button[aria-pressed=true]{color:var(--accent);background:var(--raised);border-color:var(--accent)}
.drive-bar .primary{background:#175cd3;color:white;border-color:#175cd3}
.drive button:disabled{opacity:.6;cursor:wait}
.drive-list{overflow:auto;background:var(--surface);border:1px solid var(--edge);border-radius:9px;min-height:160px}
.drive table{width:100%;text-align:left;border-collapse:collapse}
.drive th,.drive td{border-bottom:1px solid var(--edge);padding:9px 12px;white-space:nowrap}
.drive th,.drive tr:hover{background:var(--raised)}
.drive th{font-size:12px}
.drive th:first-child{width:55%}
.drive td :is(a,button){display:flex;align-items:center;gap:9px;text-align:left;white-space:normal;overflow-wrap:anywhere}
.drive svg{width:17px;height:17px;flex:none;color:var(--accent)}
.drive td :is(a,button):hover,.drive-path button,.drive-tools a{color:var(--accent);text-decoration:underline}
.drive p{padding:10px 0}
.drive-list p{padding:40px 12px;text-align:center}
.drive-error{color:#c32b28}
.dark-mode .drive-error{color:#ff9999}
.drive-tools{margin-top:20px;font-size:12px}
.drive-tools summary{cursor:pointer}
.drive-tools a{display:inline-block;margin:8px 16px 0 0}
@media(max-width:620px){.drive-bar span,.drive th:nth-child(3),.drive td:nth-child(3){display:none}.drive td,.drive th{padding:8px 5px;white-space:normal;overflow-wrap:anywhere}.drive table{table-layout:fixed}.drive th:first-child{width:50%}}
.drive-dialog{margin:auto;width:min(430px,94vw);padding:20px;background:var(--surface);color:inherit;border:1px solid var(--edge);border-radius:12px;overflow-wrap:anywhere}
.drive-dialog::backdrop{background:#071d2b88}
.drive-dialog h3{font-size:16px;font-weight:650;margin-bottom:10px}
.drive-dialog .drive-bar{margin:16px 0 0;justify-content:flex-end}
.drive-dialog .danger{background:#b42318;border-color:#b42318}
.drive select,.drive-dialog input:not([type=checkbox]){border:1px solid var(--edge);padding:6px;background:var(--surface);color:inherit;border-radius:6px;width:100%;max-width:100%}
.drive-people{max-height:35vh;overflow:auto}
.drive-people label{display:block;padding:7px;border-bottom:1px solid var(--edge)}
.drive th:first-child{width:42%}
@media(max-width:620px){.drive th:nth-child(4),.drive td:nth-child(4){display:none}.drive th:last-child{width:85px}}
</style>
<script>
function portalDrive() {
  return {
    shared:false, selected:{}, operation:'', newName:'', target:'0', folders:[], people:[],
    recipients:[], search:'', dialogError:'',
    async manage(item,action) {
      if (!action || this.busy) return;
      this.busy=true;
      this.problem='';
      this.dialogError='';
      this.selected=item;
      this.newName=item.name;
      this.operation=action;
      this.search='';
      try {
        if (action==='move') {
          const data=await this.request({action:'destinations',id:item.id});
          this.folders=data.folders;
          await this.$nextTick();
          this.target=String(this.trail.at(-1)?.id || 0);
        }
        if (action==='share') {
          const data=await this.request({action:'people',id:item.id});
          this.people=data.people;
          this.recipients=data.people.filter(p=>Number(p.selected)).map(p=>String(p.id));
        }
        this.$refs.manageDialog.showModal();
      } catch (error) { this.problem=error.message; }
      finally { this.busy=false; }
    },
    async applyChange() {
      if (this.busy) return;
      this.busy=true;
      try {
        await this.request({action:this.operation,id:this.selected.id,name:this.newName,
          target:this.target,recipients:this.recipients});
        this.$refs.manageDialog.close();
        await this.refresh(this.trail,false,false);
      } catch (error) {
        if (this.$refs.manageDialog.open) this.dialogError=error.message;
        else this.problem=error.message;
      } finally { this.busy=false; }
    },
    admin:false, all:false, busy:false, creating:false, folder:'', items:[], trail:[], progress:'', problem:'',
    init() {
      this.$watch('view', page => { if (page==='data' && !this.busy) this.browse(this.trail); });
      if (this.view==='data') this.browse([]);
    },
    size(bytes) {
      const units=['B','KB','MB','GB','TB','PB'];
      let index=0;
      while (bytes>=1024 && index<units.length-1) { bytes/=1024; index++; }
      return Number(Number(bytes).toFixed(1))+' '+units[index];
    },
    async request(payload) {
      const multipart=payload instanceof FormData;
      const response=await fetch('api/drive.php',{method:'POST',headers:spHeaders(!multipart),body:multipart?payload:JSON.stringify(payload)});
      const result=await response.json();
      if (!result.ok) throw new Error(result.message || 'Request failed.');
      return result;
    },
    async refresh(trail,all,shared=false) {
      const data=await this.request({action:'list',parent:trail.at(-1)?.id || 0,all,shared});
      this.items=data.items;
      this.admin=data.admin;
      this.trail=trail;
      this.all=all;
      this.shared=shared;
      this.creating=false;
      this.folder='';
    },
    async browse(trail,all=this.all,shared=this.shared) {
      if (this.busy) return;
      this.busy=true;
      this.problem='';
      try { await this.refresh(trail,all,shared); }
      catch (error) { this.problem=error.message; }
      finally { this.busy=false; }
    },
    async mkdir() {
      if (this.busy || this.shared || this.all) return;
      this.busy=true;
      this.problem='';
      try {
        await this.request({action:'folder',parent:this.trail.at(-1)?.id || 0,name:this.folder});
        await this.refresh(this.trail,false);
      } catch (error) { this.problem=error.message; }
      finally { this.busy=false; }
    },
    async upload(files) {
      if (this.busy || this.shared || this.all || !files.length) return;
      this.busy=true;
      this.problem='';
      const failures=[];
      try {
        for (const file of files) {
          const token=Array.from(crypto.getRandomValues(new Uint8Array(16)), n=>n.toString(16).padStart(2,'0')).join('');
          const chunkSize=1024*1024;
          try {
            for (let offset=0;offset<Math.max(1,file.size);offset+=chunkSize) {
              this.progress=file.name+' · '+Math.floor(offset/Math.max(1,file.size)*100)+'%';
              const data=new FormData();
              const info={action:'upload',name:file.name,parent:this.trail.at(-1)?.id || 0,token,offset,total:file.size};
              for (const [key,value] of Object.entries(info)) data.append(key,value);
              data.append('chunk',file.slice(offset,offset+chunkSize),'chunk.bin');
              await this.request(data);
            }
          } catch (error) { failures.push(file.name+' — '+error.message); }
        }
        await this.refresh(this.trail,false);
      } catch (error) { failures.push(error.message); }
      finally {
        this.problem=failures.join(' · ');
        this.progress='';
        this.busy=false;
      }
    }
  };
}
</script>
