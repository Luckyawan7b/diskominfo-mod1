-- =========================================================================
-- SCHEMA ERD DATA MODELER — MODUL 5: MANAJEMEN RELASI PENGGUNA (MRP)
-- Topologi Star: Hub Utama = layanans & users (beserta roles)
-- =========================================================================
-- Catatan Desain MRP:
--   1. Ditambahkan tabel hub (roles, users, layanans) agar relasi FK utuh
--      saat di-import secara mandiri ke Oracle SQL Developer Data Modeler.
--   2. mrp_konteks menjadi tabel induk konteks tahunan per layanan
--      (unique: layanan_id + tahun_penilaian), konsisten dengan MR, MPN, MPR, & MKB.
--      Kolom created_by bersifat nullable karena konteks dapat dibuat otomatis
--      saat pelapor publik (tanpa login) mengirim laporan pertama di tahun berjalan.
--   3. Relasi berjenjang 1:N tanpa tabel pivot:
--      - mrp_masalah (1) --< mrp_insiden (N) via mrp_insiden.mrp_masalah_id (ON DELETE SET NULL)
--      - mrp_insiden (1) --< mrp_kueri (N)   via mrp_kueri.mrp_insiden_id   (ON DELETE SET NULL)
--   4. Dilengkapi audit trail created_by, updated_by, & deleted_by -> users(id)
--      karena baik Operator maupun Admin memiliki hak akses CRUD penuh pada MRP.
-- =========================================================================

-- =========================================================================
-- 1. master data & authentication (hub user)
-- =========================================================================

create table roles (
    id number generated always as identity,
    nama varchar2(191 char) not null,
    label varchar2(191 char) not null,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_roles primary key (id),
    constraint uq_roles_name unique (nama)
);

create table users (
    id number generated always as identity,
    role_id number not null,
    nama_dinas varchar2(191 char),
    alias varchar2(191 char),
    nama varchar2(191 char) not null,
    nama_penanggung_jawab varchar2(191 char),
    email varchar2(191 char) not null,
    no_hp varchar2(20 char),
    email_verified_at timestamp,
    password varchar2(191 char) not null,
    remember_token varchar2(100 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    deleted_at timestamp,
    deleted_by number,
    constraint pk_users primary key (id),
    constraint uq_users_email unique (email),
    constraint fk_users_role foreign key (role_id) references roles(id) on delete cascade,
    constraint fk_users_deleted_by foreign key (deleted_by) references users(id) on delete set null
);

-- =========================================================================
-- 2. manajemen layanan (central hub topologi star)
-- =========================================================================

create table layanans (
    id number generated always as identity,
    unit_pelaksana varchar2(191 char),
    bidang_bagian varchar2(191 char),
    status_layanan varchar2(50 char) default 'berjalan' not null,
    nama_layanan varchar2(191 char) not null,
    deskripsi_layanan varchar2(4000 char),
    target_pengguna varchar2(100 char),
    kl_terkait varchar2(191 char),
    supplier_data varchar2(191 char),
    nama_data_input varchar2(4000 char),
    nama_data_output varchar2(4000 char),
    sifat_data varchar2(50 char),
    jenis_data varchar2(191 char),
    validitas_data varchar2(191 char),
    interoperabilitas number(1) default 0 not null,
    tujuan_integrasi varchar2(4000 char),
    metode_integrasi varchar2(191 char),
    link_dokumen_integrasi varchar2(191 char),
    nama_aplikasi varchar2(191 char),
    tipe_aplikasi varchar2(191 char),
    link_aplikasi varchar2(191 char),
    keluaran_aplikasi varchar2(4000 char),
    letak_server varchar2(191 char),
    link_dpa varchar2(191 char),
    tahun_pembuatan number(4,0),
    link_sla varchar2(191 char),
    link_sop varchar2(191 char),
    helpdesk varchar2(191 char),
    is_prioritas number(1) default 0 not null,
    created_by number not null,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    deleted_at timestamp,
    deleted_by number,
    constraint pk_layanans primary key (id),
    constraint fk_layanans_user foreign key (created_by) references users(id) on delete cascade,
    constraint fk_layanans_deleted_by foreign key (deleted_by) references users(id) on delete set null,
    constraint chk_status_layanan check (status_layanan in ('berjalan', 'direncanakan', 'dihentikan')),
    constraint chk_target_pengguna check (target_pengguna in ('publik/masyarakat', 'internal pemerintahan')),
    constraint chk_sifat_data check (sifat_data in ('terbuka', 'terbatas', 'tertutup'))
);

-- =========================================================================
-- 3. modul manajemen relasi pengguna (mrp)
-- =========================================================================

-- ---- 3.1 konteks tahunan mrp per layanan ----

create table mrp_konteks (
    id number generated always as identity,
    layanan_id number not null,
    tahun_penilaian number(4,0) not null,
    created_by number,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    deleted_at timestamp,
    deleted_by number,
    constraint pk_mrp_konteks primary key (id),
    constraint uq_mrp_konteks_lay_tahun unique (layanan_id, tahun_penilaian),
    constraint fk_mrp_konteks_layanan foreign key (layanan_id) references layanans(id) on delete cascade,
    constraint fk_mrp_konteks_user foreign key (created_by) references users(id) on delete set null,
    constraint fk_mrp_konteks_deleted_by foreign key (deleted_by) references users(id) on delete set null
);

-- ---- 3.2 formulir 2: permintaan layanan, tanggapan permintaan, & evaluasi sla ----

create table mrp_permintaan_layanan (
    id number generated always as identity,
    mrp_konteks_id number not null,
    -- bagian 1: permintaan layanan (pengajuan)
    id_request varchar2(50 char) not null,
    id_pengguna varchar2(100 char) not null,
    waktu_masuk timestamp not null,
    cakupan_layanan varchar2(255 char) not null,
    email varchar2(191 char),
    no_hp varchar2(50 char),
    kanal_masuk varchar2(100 char) default 'Website' not null,
    url_persyaratan varchar2(500 char),
    -- bagian 2: tanggapan permintaan
    status varchar2(50 char) default 'Diajukan' not null,
    pic varchar2(191 char),
    urgensi varchar2(20 char),
    tindakan varchar2(4000 char),
    waktu_update timestamp,
    catatan varchar2(4000 char),
    -- bagian 3: evaluasi (waktu respon & waktu penyelesaian)
    sla_respon varchar2(100 char),
    realisasi_respon varchar2(100 char),
    pencapaian_respon varchar2(30 char),
    sla_penyelesaian varchar2(100 char),
    realisasi_penyelesaian varchar2(100 char),
    pencapaian_penyelesaian varchar2(30 char),
    -- audit trail & timestamps
    created_by number,
    updated_by number,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    deleted_at timestamp,
    deleted_by number,
    constraint pk_mrp_permintaan_layanan primary key (id),
    constraint uq_mrp_permintaan_id_req unique (id_request),
    constraint fk_mrp_permintaan_konteks foreign key (mrp_konteks_id) references mrp_konteks(id) on delete cascade,
    constraint fk_mrp_permintaan_created_by foreign key (created_by) references users(id) on delete set null,
    constraint fk_mrp_permintaan_updated_by foreign key (updated_by) references users(id) on delete set null,
    constraint fk_mrp_permintaan_deleted_by foreign key (deleted_by) references users(id) on delete set null,
    constraint chk_mrp_permintaan_status check (status in (
        'Diajukan',
        'Diterima',
        'Diproses',
        'Dikembalikan',
        'Ditolak',
        'Selesai',
        'Ditutup'
    )),
    constraint chk_mrp_permintaan_urgensi check (urgensi in ('Rendah', 'Sedang', 'Tinggi')),
    constraint chk_mrp_permintaan_cap_resp check (pencapaian_respon in ('Tercapai', 'Belum Tercapai')),
    constraint chk_mrp_permintaan_cap_sele check (pencapaian_penyelesaian in ('Tercapai', 'Belum Tercapai'))
);

-- ---- 3.3 formulir 3c: manajemen masalah (dibuat sebelum insiden karena fk 1:n) ----

create table mrp_masalah (
    id number generated always as identity,
    mrp_konteks_id number not null,
    id_masalah varchar2(50 char) not null,
    diagnosa_akar_masalah varchar2(4000 char) not null,
    deskripsi_akar_masalah varchar2(4000 char) not null,
    prioritas varchar2(20 char) not null,
    solusi_sementara varchar2(4000 char),
    solusi_permanen varchar2(4000 char),
    target_waktu_selesai date,
    status varchar2(50 char) default 'Teridentifikasi' not null,
    apakah_memerlukan_perubahan number(1) default 0 not null,
    deskripsi_perubahan varchar2(4000 char),
    created_by number,
    updated_by number,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    deleted_at timestamp,
    deleted_by number,
    constraint pk_mrp_masalah primary key (id),
    constraint uq_mrp_masalah_id_prb unique (id_masalah),
    constraint fk_mrp_masalah_konteks foreign key (mrp_konteks_id) references mrp_konteks(id) on delete cascade,
    constraint fk_mrp_masalah_created_by foreign key (created_by) references users(id) on delete set null,
    constraint fk_mrp_masalah_updated_by foreign key (updated_by) references users(id) on delete set null,
    constraint fk_mrp_masalah_deleted_by foreign key (deleted_by) references users(id) on delete set null,
    constraint chk_mrp_masalah_prioritas check (prioritas in ('Rendah', 'Sedang', 'Tinggi')),
    constraint chk_mrp_masalah_status check (status in (
        'Teridentifikasi',
        'Dalam Analisis / Solusi Sementara',
        'Selesai/Ditutup'
    ))
);

-- ---- 3.4 formulir 3b: manajemen insiden (dibuat sebelum kueri karena fk 1:n) ----

create table mrp_insiden (
    id number generated always as identity,
    mrp_konteks_id number not null,
    mrp_masalah_id number,
    id_insiden varchar2(50 char) not null,
    waktu_terdeteksi timestamp not null,
    deskripsi_insiden varchar2(4000 char) not null,
    prioritas varchar2(20 char) not null,
    diagnosa_awal varchar2(4000 char),
    eskalasi varchar2(255 char),
    tindakan varchar2(4000 char),
    target_waktu_selesai timestamp,
    status varchar2(50 char) default 'Dilaporkan' not null,
    waktu_selesai timestamp,
    realisasi_penyelesaian varchar2(100 char),
    apakah_berulang number(1) default 0 not null,
    created_by number,
    updated_by number,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    deleted_at timestamp,
    deleted_by number,
    constraint pk_mrp_insiden primary key (id),
    constraint uq_mrp_insiden_id_inc unique (id_insiden),
    constraint fk_mrp_insiden_konteks foreign key (mrp_konteks_id) references mrp_konteks(id) on delete cascade,
    constraint fk_mrp_insiden_masalah foreign key (mrp_masalah_id) references mrp_masalah(id) on delete set null,
    constraint fk_mrp_insiden_created_by foreign key (created_by) references users(id) on delete set null,
    constraint fk_mrp_insiden_updated_by foreign key (updated_by) references users(id) on delete set null,
    constraint fk_mrp_insiden_deleted_by foreign key (deleted_by) references users(id) on delete set null,
    constraint chk_mrp_insiden_prioritas check (prioritas in ('Rendah', 'Sedang', 'Tinggi')),
    constraint chk_mrp_insiden_status check (status in (
        'Dilaporkan',
        'Dalam Penanganan',
        'Selesai'
    ))
);

-- ---- 3.5 formulir 3a: kueri (pertanyaan, pelaporan, masukan, dan keluhan) & tanggapan ----

create table mrp_kueri (
    id number generated always as identity,
    mrp_konteks_id number not null,
    mrp_insiden_id number,
    -- bagian 1: kueri (pengajuan)
    id_kueri varchar2(50 char) not null,
    waktu_masuk timestamp not null,
    cakupan_layanan varchar2(255 char) not null,
    id_pengguna varchar2(100 char) not null,
    email varchar2(191 char),
    no_hp varchar2(50 char),
    kanal_masuk varchar2(100 char) default 'Website' not null,
    judul varchar2(255 char) not null,
    jenis varchar2(30 char) not null,
    deskripsi varchar2(4000 char) not null,
    bukti_tambahan varchar2(255 char),
    url_bukti varchar2(500 char),
    urgensi varchar2(20 char),
    status varchar2(50 char) default 'Diajukan' not null,
    -- bagian 2: tanggapan kueri
    pic varchar2(191 char),
    respon varchar2(4000 char),
    waktu_update timestamp,
    waktu_selesai timestamp,
    realisasi_penyelesaian varchar2(100 char),
    apakah_insiden number(1) default 0 not null,
    -- audit trail & timestamps
    created_by number,
    updated_by number,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    deleted_at timestamp,
    deleted_by number,
    constraint pk_mrp_kueri primary key (id),
    constraint uq_mrp_kueri_id_q unique (id_kueri),
    constraint fk_mrp_kueri_konteks foreign key (mrp_konteks_id) references mrp_konteks(id) on delete cascade,
    constraint fk_mrp_kueri_insiden foreign key (mrp_insiden_id) references mrp_insiden(id) on delete set null,
    constraint fk_mrp_kueri_created_by foreign key (created_by) references users(id) on delete set null,
    constraint fk_mrp_kueri_updated_by foreign key (updated_by) references users(id) on delete set null,
    constraint fk_mrp_kueri_deleted_by foreign key (deleted_by) references users(id) on delete set null,
    constraint chk_mrp_kueri_jenis check (jenis in ('Pertanyaan', 'Keluhan', 'Pelaporan', 'Masukan')),
    constraint chk_mrp_kueri_urgensi check (urgensi in ('Rendah', 'Sedang', 'Tinggi')),
    constraint chk_mrp_kueri_status check (status in (
        'Diajukan',
        'Diterima',
        'Diproses',
        'Dikembalikan',
        'Ditolak',
        'Selesai',
        'Ditutup'
    ))
);
