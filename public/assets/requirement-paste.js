(() => {
  const allowed = new Set('div p br b i strong em u s sub sup ol ul li a blockquote table thead tbody tfoot tr th td'.split(' '));
  // Rebuild from inert clipboard markup. Never copy external styles or event attributes.
  window.cleanPortalRequirement = html => {
    const source = document.createElement('template');
    source.innerHTML = html;
    const result = document.createElement('div');
    function copy(node, parent) {
      if (node.nodeType === 3) {
        const text = node.data.replace(/\u00a0/g, ' ');
        if (text.trim() || !/[\r\n]/.test(text)) parent.append(text);
        return;
      }
      if (node.nodeType !== 1 || node.matches('script,style,svg,math,iframe,object,template,head,meta,link,noscript')) return;
      let tag = node.localName;
      if (/^(h[1-6]|section|article|pre|address)$/.test(tag)) tag = 'div';
      const el = allowed.has(tag) ? document.createElement(tag) : parent;
      if (el !== parent) parent.append(el);
      if (tag === 'a') {
        const url = node.getAttribute('href') || '';
        if (/^(https?:\/\/|mailto:)/i.test(url)) el.setAttribute('href', url);
      }
      let target = el;
      const style = node.style;
      function wrap(name) {
        const child = document.createElement(name);
        target.append(child);
        target = child;
      }
      if (node.localName === 'pre') {
        node.textContent.split(/\r?\n/).forEach((line,i) => {
          if (i) el.append(document.createElement('br'));
          el.append(line);
        });
        return;
      }
      if (tag !== 'br' && !/^(table|thead|tbody|tfoot|tr|ol|ul)$/.test(tag)) {
        if (/^h[1-6]$/.test(node.localName) || /^(bold|[6-9]00)$/.test(style?.fontWeight)) wrap('strong');
        if (style?.fontStyle === 'italic') wrap('em');
        if (style?.textDecorationLine.includes('underline')) wrap('u');
      }
      node.childNodes.forEach(child => copy(child, target));
    }
    source.content.childNodes.forEach(node => copy(node, result));
    return result.innerHTML;
  };
  document.addEventListener('paste', event => {
    const editor = event.target.closest('[contenteditable="true"]:is(.rich-editor,.req-editor,[x-ref="inquiryEditor"])');
    if (!editor) return;
    event.preventDefault();
    const selection = window.getSelection();
    if (!editor.contains(selection.anchorNode) || !editor.contains(selection.focusNode)) {
      selection.collapse(editor, editor.childNodes.length);
    }
    const data = event.clipboardData;
    const html = data?.getData('text/html');
    const plain = data?.getData('text/plain') || '';
    if (html) {
      const clean = window.cleanPortalRequirement(html);
      if (clean && document.execCommand('insertHTML', false, clean)) return;
    }
    if (plain) document.execCommand('insertText', false, plain.replace(/\r\n?/g, '\n'));
  });
})();
