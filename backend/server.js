const session = require('express-session');
const bcrypt = require('bcryptjs');
const express = require('express');
const cors = require('cors');
const path = require('path');

const fs = require('fs');
const multer = require('multer');

// Folder penyimpanan lampiran
const folderLampiran = path.join(
    __dirname,
    '../uploads/surat_keluar'
);

if (!fs.existsSync(folderLampiran)) {
    fs.mkdirSync(folderLampiran, { recursive: true });
}

// Pengaturan upload
const storage = multer.diskStorage({
    destination: (req, file, cb) => {
        cb(null, folderLampiran);
    },
    filename: (req, file, cb) => {
        const ekstensi = path.extname(file.originalname).toLowerCase();
        const namaFile = `surat-keluar-${Date.now()}${ekstensi}`;
        cb(null, namaFile);
    }
});

const upload = multer({
    storage,
    limits: {
        fileSize: 5 * 1024 * 1024
    },
    fileFilter: (req, file, cb) => {
        const ekstensi = path.extname(file.originalname).toLowerCase();
        const diperbolehkan = [
            '.pdf', '.doc', '.docx',
            '.jpg', '.jpeg', '.png'
        ];

        if (diperbolehkan.includes(ekstensi)) {
            cb(null, true);
        } else {
            cb(new Error('Format lampiran tidak diperbolehkan.'));
        }
    }
});

// =====================================
// UPLOAD LAMPIRAN SURAT MASUK
// =====================================

const folderMasuk = path.join(
    __dirname,
    '../uploads/surat_masuk'
);

// Membuat folder jika belum tersedia
if (!fs.existsSync(folderMasuk)) {
    fs.mkdirSync(folderMasuk, { recursive: true });
}

// Pengaturan penyimpanan surat masuk
const storageMasuk = multer.diskStorage({
    destination: (req, file, cb) => {
        cb(null, folderMasuk);
    },

    filename: (req, file, cb) => {
        const ekstensi = path.extname(file.originalname).toLowerCase();
        const namaFile = `surat-masuk-${Date.now()}${ekstensi}`;

        cb(null, namaFile);
    }
});

// Pengaturan upload surat masuk
const uploadMasuk = multer({
    storage: storageMasuk,
    limits: {
        fileSize: 5 * 1024 * 1024
    },
    fileFilter: (req, file, cb) => {
        const ekstensi = path.extname(file.originalname).toLowerCase();

        const diperbolehkan = [
            '.pdf', '.doc', '.docx',
            '.jpg', '.jpeg', '.png'
        ];

        if (diperbolehkan.includes(ekstensi)) {
            cb(null, true);
        } else {
            cb(new Error('Format lampiran tidak diperbolehkan.'));
        }
    }
});

require('dotenv').config();

const db = require('./db');

const app = express();
const PORT = process.env.PORT || 3000;


// =====================================
// UPLOAD FOTO PROFIL
// =====================================

const folderProfil = path.join(
    __dirname,
    '../uploads/profiles'
);

if (!fs.existsSync(folderProfil)) {
    fs.mkdirSync(folderProfil, { recursive: true });
}

const storageProfil = multer.diskStorage({
    destination: (req, file, cb) => {
        cb(null, folderProfil);
    },
    filename: (req, file, cb) => {
        const ekstensi = path.extname(file.originalname).toLowerCase();
        const namaFile = `profil-${Date.now()}-${Math.round(Math.random() * 1e9)}${ekstensi}`;
        cb(null, namaFile);
    }
});

const uploadProfil = multer({
    storage: storageProfil,
    limits: {
        fileSize: 2 * 1024 * 1024
    },
    fileFilter: (req, file, cb) => {
        const diperbolehkan = {
            'image/jpeg': ['.jpg', '.jpeg'],
            'image/png': ['.png'],
            'image/webp': ['.webp']
        };

        const ekstensi = path.extname(file.originalname).toLowerCase();
        const ekstensiValid = diperbolehkan[file.mimetype]?.includes(ekstensi);

        if (ekstensiValid) {
            cb(null, true);
        } else {
            cb(new Error('Foto harus berformat JPG, PNG, atau WEBP.'));
        }
    }
});


// ===============================
// PENGATURAN DASAR
// ===============================
app.use(cors());
app.use(express.json());
app.use(express.urlencoded({ extended: true }));
app.use(session({
    secret: process.env.SESSION_SECRET || 'sisfosurat-local-secret',
    resave: false,
    saveUninitialized: false,
    cookie: {
        httpOnly: true,
        secure: false, // Untuk localhost
        sameSite: 'lax',
        maxAge: 2 * 60 * 60 * 1000
    }
}));
// Menampilkan halaman HTML dari folder public
app.use(express.static(path.join(__dirname, '../public')));

// Menampilkan gambar dan aset dari folder assets
app.use('/assets', express.static(path.join(__dirname, '../assets')));

// Membaca file HTML, CSS, JavaScript, dan gambar
app.use(express.static(path.join(__dirname, '../public')));

// Membaca folder assets
app.use('/assets', express.static(path.join(__dirname, '../assets')));
app.use('/uploads', express.static(
    path.join(__dirname, '../uploads')
));

// ===============================
// API LOGIN ADMIN DAN CAMAT
// ===============================
app.post('/api/login', async (req, res) => {
    try {
        const { username, password, role } = req.body;

        if (!username || !password || !role) {
            return res.status(400).json({
                status: 'Gagal',
                message: 'Semua kolom wajib diisi.'
            });
        }

        if (!['admin', 'camat'].includes(role)) {
            return res.status(400).json({
                status: 'Gagal',
                message: 'Peran tidak valid.'
            });
        }

        const [rows] = await db.query(
            `SELECT id, name, username, password_hash, role, avatar
             FROM users
             WHERE username = ?
             LIMIT 1`,
            [username.trim()]
        );

        if (rows.length === 0) {
            return res.status(401).json({
                status: 'Gagal',
                message: 'Username atau password salah.'
            });
        }

        const user = rows[0];

        if (user.role !== role) {
            return res.status(401).json({
                status: 'Gagal',
                message: 'Peran akun tidak sesuai.'
            });
        }

        const cocok = await bcrypt.compare(
            password,
            user.password_hash
        );

        if (!cocok) {
            return res.status(401).json({
                status: 'Gagal',
                message: 'Username atau password salah.'
            });
        }

        req.session.user = {
            id: user.id,
            name: user.name,
            username: user.username,
            role: user.role,
            avatar: user.avatar
        };

        res.json({
            status: 'Berhasil',
            message: 'Login berhasil.',
            redirect: '/dashboard.html',
            user: req.session.user
        });

    } catch (error) {
        console.error('Login error:', error);

        res.status(500).json({
            status: 'Gagal',
            message: 'Terjadi kesalahan pada server.'
        });
    }
});


// ===============================
// HALAMAN UTAMA
// ===============================
app.get('/', (req, res) => {
    res.redirect('/login.html');
});

// ===============================
// TES KONEKSI DATABASE
// ===============================
app.get('/test-db', async (req, res) => {
    try {
        const [rows] = await db.query('SELECT 1 AS hasil');

        res.json({
            status: 'Berhasil',
            message: 'Node.js terhubung ke database SisfoSurat!',
            database: process.env.DB_NAME,
            hasil: rows[0].hasil
        });
    } catch (error) {
        console.error('Database error:', error.message);

        res.status(500).json({
            status: 'Gagal',
            message: 'Koneksi database belum berhasil.'
        });
    }
});


// ===============================
// API DAFTAR SURAT MASUK
// ===============================
app.get('/api/surat-masuk', async (req, res) => {
    try {
        const cari = String(req.query.cari || '').trim();
        const status = String(req.query.status || '').trim();

        let sql = `
            SELECT *
            FROM surat_masuk
            WHERE 1=1
        `;
        const params = [];

        if (cari) {
            sql += `
                AND (
                    no_surat LIKE ?
                    OR perihal LIKE ?
                    OR pengirim LIKE ?
                )
            `;
            const keyword = `%${cari}%`;
            params.push(keyword, keyword, keyword);
        }

        if (status) {
            sql += ` AND status = ?`;
            params.push(status);
        }

        sql += ` ORDER BY tanggal DESC, id DESC`;

        const [data] = await db.query(sql, params);

        const [[total]] = await db.query(
            'SELECT COUNT(*) AS jumlah FROM surat_masuk'
        );

        const [statusRows] = await db.query(`
            SELECT DISTINCT status
            FROM surat_masuk
            WHERE status IS NOT NULL AND status != ''
            ORDER BY status ASC
        `);

        res.json({
            status: 'Berhasil',
            jumlah: data.length,
            totalArsip: Number(total.jumlah),
            statusList: statusRows.map(row => row.status),
            data
        });

    } catch (error) {
        console.error('Surat masuk error:', error);

        res.status(500).json({
            status: 'Gagal',
            message: 'Data surat masuk tidak dapat ditampilkan.'
        });
    }
});


// ===============================
// API DAFTAR SURAT KELUAR
// ===============================
app.get('/api/surat-keluar', async (req, res) => {
    try {
        const cari = String(req.query.cari || '').trim();
        const status = String(req.query.status || '').trim();

        let sql = `
            SELECT *
            FROM surat_keluar
            WHERE 1=1
        `;
        const params = [];

        if (cari) {
            sql += `
                AND (
                    no_surat LIKE ?
                    OR perihal LIKE ?
                    OR penerima LIKE ?
                )
            `;
            const keyword = `%${cari}%`;
            params.push(keyword, keyword, keyword);
        }

        if (status) {
            sql += ` AND status = ?`;
            params.push(status);
        }

        sql += ` ORDER BY tanggal DESC, id DESC`;

        const [data] = await db.query(sql, params);

        const [[total]] = await db.query(
            'SELECT COUNT(*) AS jumlah FROM surat_keluar'
        );

        const [statusRows] = await db.query(`
            SELECT DISTINCT status
            FROM surat_keluar
            WHERE status IS NOT NULL AND status != ''
            ORDER BY status ASC
        `);

        res.json({
            status: 'Berhasil',
            jumlah: data.length,
            totalArsip: Number(total.jumlah),
            statusList: statusRows.map(row => row.status),
            data
        });

    } catch (error) {
        console.error('Surat keluar error:', error);

        res.status(500).json({
            status: 'Gagal',
            message: 'Data surat keluar tidak dapat ditampilkan.'
        });
    }
});

// ===============================
// API DISPOSISI
// ===============================
app.get('/api/disposisi', async (req, res) => {
    try {
        const [rows] = await db.query(
            'SELECT * FROM disposisi ORDER BY id DESC'
        );

        res.json({
            status: 'Berhasil',
            jumlah: rows.length,
            data: rows
        });
    } catch (error) {
        console.error(error.message);
        res.status(500).json({
            status: 'Gagal',
            message: 'Data disposisi tidak dapat ditampilkan.'
        });
    }
});

// ===============================
// API DATA PENGGUNA
// ===============================
app.get('/api/users', async (req, res) => {
    try {
        const [rows] = await db.query(
            'SELECT id, name, username, role, avatar, created_at FROM users'
        );

        res.json({
            status: 'Berhasil',
            jumlah: rows.length,
            data: rows
        });
    } catch (error) {
        console.error(error.message);
        res.status(500).json({
            status: 'Gagal',
            message: 'Data pengguna tidak dapat ditampilkan.'
        });
    }
});



// ======================================
// API DASHBOARD SISFOSURAT
// ======================================

app.get('/api/dashboard', async (req, res) => {
    try {
        // Statistik utama
        const [[masuk]] = await db.query(
            'SELECT COUNT(*) AS jumlah FROM surat_masuk'
        );

        const [[keluar]] = await db.query(
            'SELECT COUNT(*) AS jumlah FROM surat_keluar'
        );

        const [[bulanIni]] = await db.query(`
            SELECT
            (
                SELECT COUNT(*) FROM surat_masuk
                WHERE MONTH(tanggal) = MONTH(CURRENT_DATE())
                AND YEAR(tanggal) = YEAR(CURRENT_DATE())
            )
            +
            (
                SELECT COUNT(*) FROM surat_keluar
                WHERE MONTH(tanggal) = MONTH(CURRENT_DATE())
                AND YEAR(tanggal) = YEAR(CURRENT_DATE())
            ) AS jumlah
        `);

        const [[disposisi]] = await db.query(
            'SELECT COUNT(*) AS jumlah FROM disposisi'
        );

        // Statistik 12 bulan terakhir
        const [bulanan] = await db.query(`
            SELECT
                periode,
                SUM(masuk) AS masuk,
                SUM(keluar) AS keluar
            FROM (
                SELECT
                    DATE_FORMAT(tanggal, '%Y-%m') AS periode,
                    COUNT(*) AS masuk,
                    0 AS keluar
                FROM surat_masuk
                WHERE tanggal >= DATE_FORMAT(
                    DATE_SUB(CURRENT_DATE(), INTERVAL 11 MONTH),
                    '%Y-%m-01'
                )
                GROUP BY DATE_FORMAT(tanggal, '%Y-%m')

                UNION ALL

                SELECT
                    DATE_FORMAT(tanggal, '%Y-%m') AS periode,
                    0 AS masuk,
                    COUNT(*) AS keluar
                FROM surat_keluar
                WHERE tanggal >= DATE_FORMAT(
                    DATE_SUB(CURRENT_DATE(), INTERVAL 11 MONTH),
                    '%Y-%m-01'
                )
                GROUP BY DATE_FORMAT(tanggal, '%Y-%m')
            ) AS gabungan
            GROUP BY periode
            ORDER BY periode ASC
        `);

        // Aktivitas terbaru
        const [aktivitas] = await db.query(`
            SELECT id, 'masuk' AS tipe, no_surat, perihal,
                   tanggal, pengirim AS pihak
            FROM surat_masuk

            UNION ALL

            SELECT id, 'keluar' AS tipe, no_surat, perihal,
                   tanggal, penerima AS pihak
            FROM surat_keluar

            ORDER BY tanggal DESC, id DESC
            LIMIT 8
        `);

        res.json({
            status: 'Berhasil',
            statistik: {
                masuk: Number(masuk.jumlah),
                keluar: Number(keluar.jumlah),
                bulanIni: Number(bulanIni.jumlah),
                disposisi: Number(disposisi.jumlah)
            },
            bulanan,
            aktivitas
        });

    } catch (error) {
        console.error('Dashboard error:', error);

        res.status(500).json({
            status: 'Gagal',
            message: 'Data dashboard tidak dapat dimuat.'
        });
    }
});



// ======================================
// API TAMBAH SURAT KELUAR
// ======================================

app.post(
    '/api/surat-keluar',
    upload.single('lampiran'),
    async (req, res) => {
        try {
            const {
                no_surat,
                perihal,
                tanggal,
                penerima,
                status,
                ringkasan
            } = req.body;

            if (!perihal || !tanggal) {
                if (req.file) fs.unlinkSync(req.file.path);

                return res.status(400).json({
                    status: 'Gagal',
                    message: 'Perihal dan tanggal wajib diisi.'
                });
            }

            const statusDiizinkan = [
                'draft',
                'diajukan',
                'disetujui',
                'ditolak'
            ];

            const statusSurat = status || 'draft';

            if (!statusDiizinkan.includes(statusSurat)) {
                if (req.file) fs.unlinkSync(req.file.path);

                return res.status(400).json({
                    status: 'Gagal',
                    message: 'Status surat tidak valid.'
                });
            }

            const nomorSurat = no_surat?.trim()
                ? no_surat.trim()
                : `SK/${new Date().getFullYear()}/${Date.now()}`;

            const lampiran = req.file
                ? `uploads/surat_keluar/${req.file.filename}`
                : null;

            const sql = `
                INSERT INTO surat_keluar
                (
                    no_surat,
                    perihal,
                    tanggal,
                    penerima,
                    status,
                    ringkasan,
                    lampiran_path
                )
                VALUES (?, ?, ?, ?, ?, ?, ?)
            `;

            const [hasil] = await db.query(sql, [
                nomorSurat,
                perihal.trim(),
                tanggal,
                penerima || null,
                statusSurat,
                ringkasan || null,
                lampiran
            ]);

            res.status(201).json({
                status: 'Berhasil',
                message: 'Surat keluar berhasil disimpan.',
                id: hasil.insertId
            });

        } catch (error) {
            console.error('Simpan surat keluar:', error);

            if (req.file && fs.existsSync(req.file.path)) {
                fs.unlinkSync(req.file.path);
            }

            res.status(500).json({
                status: 'Gagal',
                message: 'Surat keluar gagal disimpan.'
            });
        }
    }
);


// ======================================
// API DETAIL SURAT DAN RIWAYAT DISPOSISI
// ======================================

app.get('/api/surat/:tipe/:id', async (req, res) => {
    console.log('API DETAIL TERPANGGIL:', req.params);
    try {
        const tipe = req.params.tipe;
        const id = Number(req.params.id);

        if (!['masuk', 'keluar'].includes(tipe) ||
            !Number.isInteger(id) || id <= 0) {
            return res.status(400).json({
                status: 'Gagal',
                message: 'Parameter surat tidak valid.'
            });
        }

        const tabel = tipe === 'masuk'
            ? 'surat_masuk'
            : 'surat_keluar';

        const [suratRows] = await db.query(
            `SELECT * FROM ${tabel} WHERE id = ? LIMIT 1`,
            [id]
        );

        if (suratRows.length === 0) {
            return res.status(404).json({
                status: 'Gagal',
                message: 'Surat tidak ditemukan.'
            });
        }

        const surat = suratRows[0];
        let disposisi = [];
        let pending = null;

        if (tipe === 'keluar') {
            const [riwayat] = await db.query(`
                SELECT d.*,
                       u.name AS pembuat,
                       v.name AS verifikator
                FROM disposisi d
                LEFT JOIN users u ON u.id = d.dibuat_oleh
                LEFT JOIN users v ON v.id = d.verifikator_id
                WHERE d.surat_id = ?
                  AND d.surat_tipe = 'keluar'
                ORDER BY d.id DESC
            `, [id]);

            disposisi = riwayat;

            const [pendingRows] = await db.query(`
                SELECT *
                FROM disposisi
                WHERE surat_id = ?
                  AND surat_tipe = 'keluar'
                  AND tujuan LIKE '%Camat%'
                  AND verifikasi_status IS NULL
                ORDER BY id DESC
                LIMIT 1
            `, [id]);

            pending = pendingRows[0] || null;
        }

        res.json({
            status: 'Berhasil',
            tipe,
            surat,
            disposisi,
            pending
        });

    } catch (error) {
        console.error('Detail surat error:', error);

        res.status(500).json({
            status: 'Gagal',
            message: 'Detail surat gagal dimuat.'
        });
    }
});

// =====================================
// API TAMBAH SURAT MASUK
// =====================================
app.post('/api/surat-masuk', (req, res, next) => {
    uploadMasuk.single('lampiran')(req, res, async (err) => {
        if (err) {
            return res.status(400).json({
                status: 'Gagal',
                message: err.message
            });
        }

        try {
            // Periksa login dan hak akses
            if (!req.session.user) {
                return res.status(401).json({
                    status: 'Gagal',
                    message: 'Silakan login terlebih dahulu.'
                });
            }

            if (req.session.user.role !== 'admin') {
                return res.status(403).json({
                    status: 'Gagal',
                    message: 'Hanya Admin yang dapat menambahkan surat masuk.'
                });
            }

            const {
                no_surat,
                perihal,
                tanggal,
                pengirim,
                lokasi_arsip,
                status,
                ringkasan
            } = req.body;

            if (!perihal || !tanggal) {
                return res.status(400).json({
                    status: 'Gagal',
                    message: 'Perihal dan tanggal wajib diisi.'
                });
            }

            const lokasi = lokasi_arsip || null;
            const statusSurat = status || 'baru';

            if (
                lokasi &&
                !['Lemari 1', 'Lemari 2'].includes(lokasi)
            ) {
                return res.status(400).json({
                    status: 'Gagal',
                    message: 'Lokasi arsip tidak valid.'
                });
            }

            if (
                !['baru', 'didisposisikan', 'arsip'].includes(statusSurat)
            ) {
                return res.status(400).json({
                    status: 'Gagal',
                    message: 'Status surat tidak valid.'
                });
            }

            const nomorSurat = no_surat?.trim()
                || `SM-${Date.now()}`;

            const lampiranPath = req.file
                ? `uploads/surat_masuk/${req.file.filename}`
                : null;

            const sql = `
                INSERT INTO surat_masuk
                (
                    no_surat,
                    perihal,
                    tanggal,
                    pengirim,
                    lokasi_arsip,
                    status,
                    ringkasan,
                    lampiran_path,
                    created_by
                )
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            `;

            const values = [
                nomorSurat,
                perihal.trim(),
                tanggal,
                pengirim?.trim() || null,
                lokasi,
                statusSurat,
                ringkasan?.trim() || null,
                lampiranPath,
                req.session.user.id
            ];

            await db.execute(sql, values);

            return res.status(201).json({
                status: 'Berhasil',
                message: 'Surat masuk berhasil disimpan.'
            });

        } catch (error) {
            console.error('Tambah surat masuk:', error);

            return res.status(500).json({
                status: 'Gagal',
                message: 'Terjadi kesalahan saat menyimpan surat masuk.'
            });
        }
    });
});


// =====================================
// API LAPORAN SURAT
// =====================================
app.get('/api/laporan', async (req, res) => {
    try {
        let { from, to, tipe = 'all' } = req.query;

        const tanggalValid = value =>
            /^\d{4}-\d{2}-\d{2}$/.test(value || '') &&
            !Number.isNaN(Date.parse(value));

        if (!tanggalValid(from)) {
            from = new Date(
                new Date().getFullYear(),
                new Date().getMonth(),
                1
            ).toISOString().slice(0, 10);
        }

        if (!tanggalValid(to)) {
            to = new Date().toISOString().slice(0, 10);
        }

        if (from > to) {
            [from, to] = [to, from];
        }

        if (!['all', 'masuk', 'keluar'].includes(tipe)) {
            tipe = 'all';
        }

        const rows = [];
        const agg = {
            masuk: 0,
            keluar: 0,
            total: 0
        };

        // SURAT MASUK
        if (tipe === 'all' || tipe === 'masuk') {
            const [masuk] = await db.query(
                `SELECT
                    'masuk' AS tipe,
                    no_surat,
                    perihal,
                    DATE_FORMAT(tanggal, '%Y-%m-%d') AS tanggal,
                    pengirim AS pihak,
                    status
                 FROM surat_masuk
                 WHERE tanggal >= ? AND tanggal < DATE_ADD(?, INTERVAL 1 DAY)
                 ORDER BY tanggal DESC`,
                [from, to]
            );

            rows.push(...masuk);
            agg.masuk = masuk.length;
        }

        // SURAT KELUAR
        if (tipe === 'all' || tipe === 'keluar') {
            const [keluar] = await db.query(
                `SELECT
                    'keluar' AS tipe,
                    no_surat,
                    perihal,
                    DATE_FORMAT(tanggal, '%Y-%m-%d') AS tanggal,
                    penerima AS pihak,
                    status
                 FROM surat_keluar
                 WHERE tanggal >= ? AND tanggal < DATE_ADD(?, INTERVAL 1 DAY)
                 ORDER BY tanggal DESC`,
                [from, to]
            );

            rows.push(...keluar);
            agg.keluar = keluar.length;
        }

        // URUTKAN DATA BERDASARKAN TANGGAL
        rows.sort((a, b) =>
            String(b.tanggal).localeCompare(String(a.tanggal))
        );

        agg.total = agg.masuk + agg.keluar;

        // REKAP BULANAN
        const bulanan = {};

        rows.forEach(row => {
            const tanggal = String(row.tanggal).slice(0, 10);
            const bulan = tanggal.slice(0, 7);

            if (!bulanan[bulan]) {
                bulanan[bulan] = {
                    masuk: 0,
                    keluar: 0
                };
            }

            bulanan[bulan][row.tipe]++;
        });

       
const namaBulan = [
    'Jan', 'Feb', 'Mar', 'Apr',
    'Mei', 'Jun', 'Jul', 'Agu',
    'Sep', 'Okt', 'Nov', 'Des'
];

const monthly = Object.entries(bulanan)
    .sort(([a], [b]) => a.localeCompare(b))
    .map(([bulan, jumlah]) => {
        const bagianTanggal = bulan.split('-');
        const tahun = bagianTanggal[0];
        const nomorBulan = Number(bagianTanggal[1]);

        const labelBulan =
            namaBulan[nomorBulan - 1] || 'Bulan tidak diketahui';

        return {
            label: labelBulan + ' ' + tahun,
            masuk: jumlah.masuk,
            keluar: jumlah.keluar
        };
    });


        res.json({
            status: 'Berhasil',
            agg,
            jumlah: rows.length,
            data: rows,
            monthly
        });

    } catch (error) {
        console.error('API LAPORAN:', error);

        res.status(500).json({
            status: 'Gagal',
            message: 'Data laporan tidak dapat ditampilkan.'
        });
    }
});

// =====================================
// API EKSPOR LAPORAN CSV
// =====================================
app.get('/api/laporan/export', async (req, res) => {
    try {
        const { from, to, tipe = 'all' } = req.query;

        if (!/^\d{4}-\d{2}-\d{2}$/.test(from || '') ||
            !/^\d{4}-\d{2}-\d{2}$/.test(to || '') ||
            !['all', 'masuk', 'keluar'].includes(tipe)) {
            return res.status(400).send('Filter laporan tidak valid.');
        }

        const rows = [];

        if (tipe === 'all' || tipe === 'masuk') {
            const [data] = await db.query(
                `SELECT 'Masuk' AS jenis, no_surat, perihal,
                        tanggal, pengirim AS pihak, status
                 FROM surat_masuk WHERE tanggal BETWEEN ? AND ?`,
                [from, to]
            );
            rows.push(...data);
        }

        if (tipe === 'all' || tipe === 'keluar') {
            const [data] = await db.query(
                `SELECT 'Keluar' AS jenis, no_surat, perihal,
                        tanggal, penerima AS pihak, status
                 FROM surat_keluar WHERE tanggal BETWEEN ? AND ?`,
                [from, to]
            );
            rows.push(...data);
        }

        const escapeCSV = value =>
            '"' + String(value ?? '').replace(/"/g, '""') + '"';

        const isi = [
            ['Jenis', 'Nomor Surat', 'Perihal', 'Tanggal', 'Pengirim/Penerima', 'Status'],
            ...rows.map(row => [
                row.jenis, row.no_surat, row.perihal,
                row.tanggal, row.pihak, row.status
            ])
        ].map(row => row.map(escapeCSV).join(';')).join('\r\n');

        res.setHeader('Content-Type', 'text/csv; charset=utf-8');
        res.setHeader(
            'Content-Disposition',
            'attachment; filename="laporan-surat.csv"'
        );

        res.send('\uFEFF' + isi);

    } catch (error) {
        console.error('EKSPOR LAPORAN:', error);
        res.status(500).send('Gagal mengekspor laporan.');
    }
});


// =====================================
// API PROFIL PENGGUNA
// =====================================

// AMBIL DATA PROFIL
app.get('/api/profile', async (req, res) => {
    try {
        if (!req.session.user) {
            return res.status(401).json({
                status: 'Gagal',
                message: 'Silakan login terlebih dahulu.'
            });
        }

        const [rows] = await db.query(
            `SELECT id, name, username, role, avatar
             FROM users
             WHERE id = ?
             LIMIT 1`,
            [req.session.user.id]
        );

        if (rows.length === 0) {
            return res.status(404).json({
                status: 'Gagal',
                message: 'Data pengguna tidak ditemukan.'
            });
        }

        res.json({
            status: 'Berhasil',
            data: rows[0]
        });

    } catch (error) {
        console.error('Ambil profil:', error);

        res.status(500).json({
            status: 'Gagal',
            message: 'Data profil gagal dimuat.'
        });
    }
});


// PERBARUI PROFIL
app.post('/api/profile', (req, res) => {

    uploadProfil.single('avatar')(req, res, async (err) => {

        if (err) {
            return res.status(400).json({
                status: 'Gagal',
                message: err.message
            });
        }

        try {
            if (!req.session.user) {
                if (req.file) fs.unlinkSync(req.file.path);

                return res.status(401).json({
                    status: 'Gagal',
                    message: 'Silakan login terlebih dahulu.'
                });
            }

            const userId = req.session.user.id;

            const {
                name,
                username,
                old_password,
                new_password,
                confirm_password
            } = req.body;

            const nama = String(name || '').trim();
            const namaUsername = String(username || '').trim();

            if (!nama || !namaUsername) {
                if (req.file) fs.unlinkSync(req.file.path);

                return res.status(400).json({
                    status: 'Gagal',
                    message: 'Nama dan username wajib diisi.'
                });
            }

            // Ambil data pengguna saat ini
            const [users] = await db.query(
                `SELECT id, name, username, password_hash, role, avatar
                 FROM users
                 WHERE id = ?
                 LIMIT 1`,
                [userId]
            );

            if (users.length === 0) {
                if (req.file) fs.unlinkSync(req.file.path);

                return res.status(404).json({
                    status: 'Gagal',
                    message: 'Pengguna tidak ditemukan.'
                });
            }

            const user = users[0];

            // Periksa username duplikat
            const [duplicate] = await db.query(
                `SELECT id FROM users
                 WHERE username = ? AND id != ?
                 LIMIT 1`,
                [namaUsername, userId]
            );

            if (duplicate.length > 0) {
                if (req.file) fs.unlinkSync(req.file.path);

                return res.status(409).json({
                    status: 'Gagal',
                    message: 'Username sudah digunakan akun lain.'
                });
            }

            // Foto profil
            const avatar = req.file
                ? req.file.filename
                : user.avatar;

            // Pemeriksaan password
            const gantiPassword =
                old_password || new_password || confirm_password;

            let passwordHash = user.password_hash;

            if (gantiPassword) {
                if (!old_password || !new_password || !confirm_password) {
                    if (req.file) fs.unlinkSync(req.file.path);

                    return res.status(400).json({
                        status: 'Gagal',
                        message: 'Semua kolom password wajib diisi.'
                    });
                }

                const cocok = await bcrypt.compare(
                    old_password,
                    user.password_hash
                );

                if (!cocok) {
                    if (req.file) fs.unlinkSync(req.file.path);

                    return res.status(400).json({
                        status: 'Gagal',
                        message: 'Password lama tidak sesuai.'
                    });
                }

                if (new_password.length < 8) {
                    if (req.file) fs.unlinkSync(req.file.path);

                    return res.status(400).json({
                        status: 'Gagal',
                        message: 'Password baru minimal 8 karakter.'
                    });
                }

                if (new_password !== confirm_password) {
                    if (req.file) fs.unlinkSync(req.file.path);

                    return res.status(400).json({
                        status: 'Gagal',
                        message: 'Konfirmasi password tidak sama.'
                    });
                }

                passwordHash = await bcrypt.hash(new_password, 10);
            }

            // Simpan perubahan profil
            await db.query(
                `UPDATE users
                 SET name = ?,
                     username = ?,
                     avatar = ?,
                     password_hash = ?
                 WHERE id = ?`,
                [
                    nama,
                    namaUsername,
                    avatar,
                    passwordHash,
                    userId
                ]
            );

            // Perbarui session
            req.session.user.name = nama;
            req.session.user.username = namaUsername;
            req.session.user.avatar = avatar;

            // Hapus foto lama setelah foto baru berhasil disimpan
            if (
                req.file &&
                user.avatar &&
                user.avatar !== avatar
            ) {
                const fotoLama = path.join(
                    folderProfil,
                    path.basename(user.avatar)
                );

                if (fs.existsSync(fotoLama)) {
                    fs.unlinkSync(fotoLama);
                }
            }

            return res.json({
                status: 'Berhasil',
                message: 'Profil berhasil diperbarui.',
                data: {
                    id: userId,
                    name: nama,
                    username: namaUsername,
                    role: user.role,
                    avatar
                }
            });

        } catch (error) {
            console.error('Update profil:', error);

            if (req.file && fs.existsSync(req.file.path)) {
                fs.unlinkSync(req.file.path);
            }

            return res.status(500).json({
                status: 'Gagal',
                message: 'Profil gagal diperbarui.'
            });
        }
    });
});


// ===============================
// PENANGANAN HALAMAN TIDAK DITEMUKAN
// ===============================
app.use((req, res) => {
    res.status(404).send('Halaman atau API tidak ditemukan.');
});

// ===============================
// MENJALANKAN SERVER
// ===============================
app.listen(PORT, () => {
    console.log(`Server SisfoSurat berjalan di port ${PORT}`);
});
