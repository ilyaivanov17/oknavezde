(() => {
  const editor = document.querySelector('[data-blog-editor]');
  const source = document.getElementById('blog-content-source');
  if (!editor || !source) return;

  const sync = () => { source.value = editor.innerHTML; };
  document.querySelectorAll('.blog-editor-toolbar [data-cmd]').forEach((button) => {
    button.addEventListener('click', () => {
      editor.focus();
      const command = button.dataset.cmd;
      if (command === 'createLink') {
        const url = window.prompt('Введите адрес ссылки (https://...)');
        if (url && /^(https?:\/\/|mailto:|tel:|\/)/i.test(url)) document.execCommand(command, false, url);
      } else {
        document.execCommand(command, false, null);
      }
      sync();
    });
  });
  document.querySelectorAll('.blog-editor-toolbar [data-block]').forEach((button) => {
    button.addEventListener('click', () => {
      editor.focus();
      document.execCommand('formatBlock', false, button.dataset.block);
      sync();
    });
  });
  editor.addEventListener('input', sync);
  const form = editor.closest('form');
  if (form) form.addEventListener('submit', sync);
})();


(() => {
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (event) => {
      const message = form.dataset.confirm || 'Подтвердите действие.';
      if (!window.confirm(message)) event.preventDefault();
    });
  });
})();
