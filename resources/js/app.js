// Sidebar responsif
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('sidebar-overlay');
const toggle = document.getElementById('sidebar-toggle');

function setSidebar(open) {
    sidebar?.classList.toggle('-translate-x-full', !open);
    overlay?.classList.toggle('hidden', !open);
}

toggle?.addEventListener('click', () => {
    setSidebar(sidebar.classList.contains('-translate-x-full'));
});
overlay?.addEventListener('click', () => setSidebar(false));

// Konfirmasi sebelum tindakan penting: <form data-confirm="Yakin?">
document.addEventListener('submit', (event) => {
    const pesan = event.target.dataset?.confirm;
    if (pesan && !window.confirm(pesan)) {
        event.preventDefault();
    }
});

// Form pengguna: tampilkan pilihan ekskul hanya jika role = pengurus.
// (Hanya kenyamanan tampilan; aturan sebenarnya dipaksa di backend.)
const roleSelect = document.getElementById('role');
const ekskulField = document.getElementById('ekskul-field');

if (roleSelect && ekskulField) {
    const sinkronkan = () => {
        ekskulField.classList.toggle('hidden', roleSelect.value !== 'pengurus');
    };
    roleSelect.addEventListener('change', sinkronkan);
    sinkronkan();
}
// Checkbox "pilih semua": <input type="checkbox" data-check-all="nama_field[]">
document.querySelectorAll('[data-check-all]').forEach((master) => {
    master.addEventListener('change', () => {
        document
            .querySelectorAll(`input[name="${master.dataset.checkAll}"]`)
            .forEach((kotak) => (kotak.checked = master.checked));
    });
});

// Tombol "Semua hadir": <button data-set-all="H"> mencentang radio bernilai H di form yang sama.
document.querySelectorAll('[data-set-all]').forEach((tombol) => {
    tombol.addEventListener('click', () => {
        tombol
            .closest('form')
            .querySelectorAll(`input[type="radio"][value="${tombol.dataset.setAll}"]`)
            .forEach((radio) => (radio.checked = true));
    });
});
