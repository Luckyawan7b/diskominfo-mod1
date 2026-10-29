-- =========================================================================
-- SCHEMA ERD DATA MODELER — MODUL 2: MANAJEMEN PENGETAHUAN (MPN)
-- Topologi Star: Hub Utama = layanans & users (beserta roles)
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
-- 3. modul manajemen pengetahuan (mpn)
-- =========================================================================

-- ---- 3.1 tabel referensi mpn ----

create table ref_aspek_pemdi (
    id number generated always as identity,
    nama varchar2(191 char) not null,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_ref_aspek_pemdi primary key (id),
    constraint uq_aspek_pemdi_nama unique (nama)
);

create table ref_indikator_pemdi (
    id number generated always as identity,
    ref_aspek_pemdi_id number not null,
    nama varchar2(191 char) not null,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_ref_indikator_pemdi primary key (id),
    constraint fk_indikator_aspek_pemdi foreign key (ref_aspek_pemdi_id) references ref_aspek_pemdi(id) on delete cascade
);

create table ref_metode_pengolahan (
    id number generated always as identity,
    nama varchar2(191 char) not null,
    deskripsi varchar2(4000 char),
    contoh_output varchar2(4000 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_ref_metode_pengolahan primary key (id),
    constraint uq_metode_pengolahan_nama unique (nama)
);

-- ---- 3.2 tabel inti & transaksi mpn ----

create table mpn_konteks (
    id number generated always as identity,
    layanan_id number not null,
    tahun_penilaian number(4,0) not null,
    tahun_pelaksanaan number(4,0),
    created_by number not null,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    deleted_at timestamp,
    deleted_by number,
    constraint pk_mpn_konteks primary key (id),
    constraint uq_mpn_konteks_lay_tahun unique (layanan_id, tahun_penilaian),
    constraint fk_mpn_konteks_layanan foreign key (layanan_id) references layanans(id) on delete cascade,
    constraint fk_mpn_konteks_user foreign key (created_by) references users(id) on delete cascade,
    constraint fk_mpn_konteks_deleted_by foreign key (deleted_by) references users(id) on delete set null
);

create table mpn_indikator_capaian (
    id number generated always as identity,
    mpn_konteks_id number not null,
    urutan number(5,0) default 0 not null,
    indikator varchar2(191 char) not null,
    kondisi_as_is number(8,2),
    kondisi_to_be number(8,2),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mpn_indikator_capaian primary key (id),
    constraint fk_mpn_ind_cap_konteks foreign key (mpn_konteks_id) references mpn_konteks(id) on delete cascade
);

create table mpn_evaluasi_indikator (
    id number generated always as identity,
    mpn_indikator_capaian_id number not null,
    realisasi number(8,2),
    analisis varchar2(4000 char),
    tindak_lanjut varchar2(4000 char),
    pelaksana_terkait varchar2(191 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mpn_evaluasi_indikator primary key (id),
    constraint uq_mpn_eval_ind_cap unique (mpn_indikator_capaian_id),
    constraint fk_mpn_eval_ind_cap foreign key (mpn_indikator_capaian_id) references mpn_indikator_capaian(id) on delete cascade
);

create table mpn_pengetahuan (
    id number generated always as identity,
    mpn_konteks_id number not null,
    nama_sub_fitur varchar2(191 char) not null,
    layanan_prioritas number(1) default 0 not null,
    nama_pengetahuan varchar2(4000 char) not null,
    sudah_terdokumentasi varchar2(50 char),
    ref_aspek_pemdi_id number,
    ref_indikator_pemdi_id number,
    apakah_terdokumentasi number(1),
    created_by number,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    deleted_at timestamp,
    deleted_by number,
    constraint pk_mpn_pengetahuan primary key (id),
    constraint fk_mpn_pengetahuan_konteks foreign key (mpn_konteks_id) references mpn_konteks(id) on delete cascade,
    constraint fk_mpn_peng_aspek_pemdi foreign key (ref_aspek_pemdi_id) references ref_aspek_pemdi(id) on delete set null,
    constraint fk_mpn_peng_ind_pemdi foreign key (ref_indikator_pemdi_id) references ref_indikator_pemdi(id) on delete set null,
    constraint fk_mpn_pengetahuan_user foreign key (created_by) references users(id) on delete set null,
    constraint fk_mpn_pengetahuan_deleted_by foreign key (deleted_by) references users(id) on delete set null,
    constraint chk_sudah_terdokumentasi check (sudah_terdokumentasi in ('Sudah', 'Belum'))
);

create table mpn_rencana_dokumentasi (
    id number generated always as identity,
    mpn_pengetahuan_id number not null,
    target_tahun_ini number(1) default 0 not null,
    pemilik_pengetahuan varchar2(191 char),
    tipe_teks number(1) default 0 not null,
    tipe_gambar number(1) default 0 not null,
    tipe_audio number(1) default 0 not null,
    tipe_video number(1) default 0 not null,
    penanggung_jawab varchar2(191 char),
    target_waktu_dokumentasi varchar2(191 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mpn_renc_dokumentasi primary key (id),
    constraint uq_mpn_renc_dok_peng unique (mpn_pengetahuan_id),
    constraint fk_mpn_renc_dok_peng foreign key (mpn_pengetahuan_id) references mpn_pengetahuan(id) on delete cascade
);

create table mpn_pengumpulan (
    id number generated always as identity,
    mpn_pengetahuan_id number not null,
    revisi_dari_id number,
    id_pengetahuan varchar2(191 char) not null,
    nama_pengetahuan varchar2(191 char),
    tanggal_pengumpulan date,
    unit_pengumpulan varchar2(191 char),
    lokasi_penyimpanan_lain varchar2(191 char),
    keterangan_lokasi_lainnya varchar2(4000 char),
    status_publikasi_simpan varchar2(50 char),
    visibilitas_dokumen varchar2(50 char),
    ref_metode_pengolahan_id number,
    deskripsi_pengolahan varchar2(4000 char),
    tanggal_update_terakhir date,
    rating_pengetahuan number(3,2),
    penulis varchar2(191 char),
    label_tags varchar2(191 char),
    kontributor varchar2(191 char),
    url varchar2(191 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    deleted_at timestamp,
    constraint pk_mpn_pengumpulan primary key (id),
    constraint fk_mpn_peng_pengetahuan foreign key (mpn_pengetahuan_id) references mpn_pengetahuan(id) on delete cascade,
    constraint fk_mpn_peng_revisi foreign key (revisi_dari_id) references mpn_pengumpulan(id) on delete set null,
    constraint fk_mpn_peng_metode foreign key (ref_metode_pengolahan_id) references ref_metode_pengolahan(id) on delete set null,
    constraint chk_status_publikasi check (status_publikasi_simpan in ('Draft', 'Ditolak', 'Dipublikasikan', 'Diarsipkan')),
    constraint chk_visibilitas_dok check (visibilitas_dokumen in ('Publik', 'Internal'))
);

create table mpn_pemanfaatan (
    id number generated always as identity,
    mpn_pengumpulan_id number not null,
    tanggal_pemanfaatan date,
    jenis_pengguna varchar2(50 char),
    unit_pengguna varchar2(191 char),
    tujuan_pemanfaatan varchar2(4000 char),
    rating number(3,0),
    created_by number,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mpn_pemanfaatan primary key (id),
    constraint fk_mpn_peman_pengumpulan foreign key (mpn_pengumpulan_id) references mpn_pengumpulan(id) on delete cascade,
    constraint fk_mpn_peman_user foreign key (created_by) references users(id) on delete set null,
    constraint chk_jenis_pengguna check (jenis_pengguna in ('Publik', 'Internal'))
);

create table mpn_alih_pengetahuan (
    id number generated always as identity,
    mpn_pengumpulan_id number not null,
    tanggal_kegiatan varchar2(191 char),
    metode_pelatihan number(1) default 0 not null,
    metode_workshop number(1) default 0 not null,
    metode_sosialisasi number(1) default 0 not null,
    metode_mentoring number(1) default 0 not null,
    metode_sharing number(1) default 0 not null,
    metode_lainnya number(1) default 0 not null,
    keterangan_lainnya varchar2(4000 char),
    penerima_pengetahuan varchar2(191 char),
    hasil_evaluasi varchar2(4000 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mpn_alih_pengetahuan primary key (id),
    constraint fk_mpn_alih_pengumpulan foreign key (mpn_pengumpulan_id) references mpn_pengumpulan(id) on delete cascade
);
