// Keep search, filters, links, modals, history and downloads available.
(() => {
  const initial = document.currentScript.dataset.frozen === '1';
  const actions = new Set(`
    saveStageUpdate submitCompleteInquiry saveTask updateStepStatus saveInstruction
    saveRemark autoSaveRemark saveAdminRemark saveTeamRemark deleteTeamRemark
    deleteStep deleteInquiry uploadInquiryFiles deleteInquiryAttachment updateStepDue
    updateStepAssignee uploadStepFiles submitStepUpload deleteStepAttachment
    submitCategoryModal removeProjectCategory addInquiry accountAction changeRole
    saveCustomRole saveRoleDescription clearAllNotifs saveEditMsg deleteMsg
    deleteMsgAttachment submitForward createGroupSubmit sendMessage sendComposer
    sendChatAttachment saveEditGroup saveAddMembers deleteActiveGroup submitAnnouncement
    deleteAnnouncement uploadResources saveResourceTitle deleteResource saveNote
    updateNote deleteNote submitLeave decideLeave cancelLeave issueWarning revokeWarning
    saveTeam deleteTeam assignTeamTask setTeamTaskStatus setTeamTaskRemark deleteTeamTask
    addFollowUp completeFollowUp deleteFollowUp completeFuDashboard holSave holDelete
    setProjectStatus rmComplete rmDel rmAdd directAddUser saveGrants complete del add
    applyChange mkdir upload manage saveEmailResult saveAddRecord saveResult
    saveActivity saveCompanyEdit createLead saveAddInquiry
  `.trim().split(/\s+/));
  const selector = 'button,input,select,textarea,a,form,[role=button],[contenteditable]';
  function writes(el) {
    if (el.matches('form[method=post i],input[type=file]')) return true;
    return [...el.attributes].some(({name,value}) =>
      /^(?:@|x-on:)(click|submit|change|blur|input|keydown|keyup|drop)/.test(name)
      && (value.match(/\b\w+(?=\s*\(|$)/g) || []).some(word => actions.has(word)));
  }
  function mark(el) {
    if (!writes(el)) return;
    el.setAttribute('data-write-locked', '');
    el.setAttribute('inert', '');
  }
  const observer = new MutationObserver(records => {
    for (const record of records) for (const node of record.addedNodes) {
      if (node.nodeType !== 1) continue;
      if (node.matches(selector)) mark(node);
      node.querySelectorAll(selector).forEach(mark);
    }
  });
  window.spSetFrozen = frozen => {
    if (window.spFrozen === frozen) return;
    window.spFrozen = frozen;
    if (frozen) {
      observer.observe(document.documentElement, {subtree:true, childList:true});
      document.querySelectorAll(selector).forEach(mark);
    } else {
      observer.disconnect();
      document.querySelectorAll('[data-write-locked]').forEach(el => {
        el.removeAttribute('data-write-locked');
        el.removeAttribute('inert');
      });
    }
  };
  window.spSetFrozen(initial);
  // Cover keyboard submits and non-button Alpine controls as well.
  for (const type of ['click','submit','change','drop','keydown','blur','input']) {
    document.addEventListener(type, event => {
      if (!window.spFrozen) return;
      for (const el of event.composedPath()) {
        if (!(el instanceof Element) || !writes(el)) continue;
        event.preventDefault();
        event.stopImmediatePropagation();
        return;
      }
    }, true);
  }
})();
