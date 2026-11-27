(function () {
  const config = window.vanRegenMediaDelete;
  if (!config || !document.body) return;

  const addDeleteButtons = (root) => {
    if (!root || typeof root.querySelectorAll !== 'function') return;
    if (root instanceof Element && root.matches('.attachments .attachment[data-id]')) {
      addDeleteButton(root);
    }

    root.querySelectorAll('.attachments .attachment[data-id]').forEach(addDeleteButton);
  };

  const addDeleteButton = (attachment) => {
    if (attachment.querySelector('.vanregen-media-delete')) return;

    const filename = attachment.querySelector('.filename');
    const button = document.createElement('button');
    button.type = 'button';
    button.className = 'vanregen-media-delete';
    button.textContent = config.deleteLabel;
    button.setAttribute(
      'aria-label',
      `${config.deleteLabel} ${
        filename?.textContent?.trim() || attachment.getAttribute('aria-label') || config.mediaLabel
      }`,
    );
    attachment.append(button);
  };

  addDeleteButtons(document);
  new MutationObserver((mutations) => {
    mutations.forEach((mutation) => {
      mutation.addedNodes.forEach(addDeleteButtons);
    });
  }).observe(document.body, { childList: true, subtree: true });

  document.addEventListener('click', async (event) => {
    const target = event.target;
    if (!(target instanceof Element)) return;

    const button = target.closest('.vanregen-media-delete');
    if (!(button instanceof HTMLButtonElement)) return;
    event.preventDefault();
    event.stopPropagation();

    const attachment = button.closest('.attachment[data-id]');
    const attachmentId = attachment?.getAttribute('data-id');
    if (!attachment || !attachmentId || !window.confirm(config.confirm)) return;

    button.disabled = true;
    try {
      const response = await fetch(config.ajaxUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
        body: new URLSearchParams({
          action: 'vanregen_delete_media',
          nonce: config.nonce,
          attachment_id: attachmentId,
        }).toString(),
      });
      const result = await response.json().catch(() => null);
      if (!response.ok || !result?.success) {
        throw new Error(result?.data?.message || config.error);
      }
      window.location.reload();
    } catch (error) {
      button.disabled = false;
      window.alert(error instanceof Error ? error.message : config.error);
    }
  });
})();
