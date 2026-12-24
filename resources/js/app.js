// Sidebar responsif
const sidebar = document.getElementById('sidebar');
const overlay = document.getElementById('sidebar-overlay');
const toggle = document.getElementById('sidebar-toggle');

function setSidebar(open) {
    sidebar?.classList.toggle('-translate-x-full', !open);
    sidebar?.classList.toggle('invisible', !open);
    overlay?.classList.toggle('hidden', !open);
    document.body.classList.toggle('overflow-hidden', open);
    toggle?.setAttribute('aria-expanded', String(open));
}

toggle?.addEventListener('click', () => {
    setSidebar(sidebar.classList.contains('-translate-x-full'));
});
overlay?.addEventListener('click', () => setSidebar(false));
document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') setSidebar(false);
});
// Layar dilebarkan saat drawer terbuka: tutup, supaya scroll tidak terkunci
window.matchMedia('(min-width: 64rem)').addEventListener('change', () => setSidebar(false));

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

// Dashboard: cari dan urutkan ekskul
const cari = document.getElementById('cari-ekskul');
const urut = document.getElementById('urut-ekskul');
const baris = [...document.querySelectorAll('.baris-ekskul')];

cari?.addEventListener('input', () => {
    const kata = cari.value.trim().toLowerCase();
    baris.forEach((el) => {
        el.hidden = !`${el.dataset.nama} ${el.dataset.kode}`.toLowerCase().includes(kata);
    });
});

urut?.addEventListener('change', () => {
    const kunci = urut.value;
    [...baris]
        .sort((a, b) => kunci === 'nama'
            ? a.dataset.nama.localeCompare(b.dataset.nama)
            : b.dataset[kunci] - a.dataset[kunci])
        .forEach((el) => el.parentElement.appendChild(el));
});

// Angka statistik naik saat halaman dibuka
if (window.matchMedia('(prefers-reduced-motion: no-preference)').matches) {
    document.querySelectorAll('[data-angka]').forEach((el) => {
        const target = Number(el.dataset.angka);
        const mulai = performance.now();
        const langkah = (waktu) => {
            const p = Math.min((waktu - mulai) / 700, 1);
            el.textContent = Math.round(target * p).toLocaleString('id-ID');
            if (p < 1) requestAnimationFrame(langkah);
        };
        requestAnimationFrame(langkah);
    });
}
