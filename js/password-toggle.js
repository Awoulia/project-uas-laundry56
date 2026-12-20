// Tombol mata untuk menampilkan / menyembunyikan password yang sedang diketik.
// Pakai: <button type="button" data-toggle-password data-target="idInput"> ... </button>
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-toggle-password]').forEach((button) => {
    const target = document.getElementById(button.getAttribute('data-target'));
    if (!target) return;

    const icon = button.querySelector('i');

    const sync = () => {
      const shown = target.type === 'text';
      if (icon) {
        icon.className = shown ? 'bi bi-eye-slash' : 'bi bi-eye';
      }
      const label = shown ? 'Sembunyikan password' : 'Tampilkan password';
      button.setAttribute('aria-label', label);
      button.setAttribute('title', label);
      button.setAttribute('aria-pressed', shown ? 'true' : 'false');
    };

    button.addEventListener('click', () => {
      target.type = target.type === 'password' ? 'text' : 'password';
      sync();
      target.focus({ preventScroll: true });
    });

    sync();
  });
});
