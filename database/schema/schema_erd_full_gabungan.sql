-- =========================================================================
-- SCHEMA ERD DATA MODELER — GABUNGAN FULL DATABASE (MODUL 1 s/d 7: MRP)
-- =========================================================================
-- Daftar Modul:
--   1. Master Data & Authentication (roles, users)
--   2. Manajemen Layanan & Referensi (layanans, ref_sasaran_nasional)
--   3. Modul Transaksi Manajemen Risiko / MR (mr_*)
--   4. Modul Transaksi Manajemen Pengetahuan / MPN (ref_*, mpn_*)
--   5. Modul Manajemen Perubahan / MPR (ref_*, mpr_*)
--   6. Modul Manajemen Keberlangsungan Bisnis / MKB - BCP/DRP (ref_kriteria_bia, mkb_*)
--   7. Modul Manajemen Relasi Pengguna / MRP (mrp_*)
-- =========================================================================

-- =========================================================================
-- 1. master data & authentication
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
-- 2. manajemen layanan & referensi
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

create table ref_sasaran_nasional (
    id number generated always as identity,
    teks_sasaran varchar2(500 char) not null,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_ref_sasaran primary key (id),
    constraint uq_sasaran_teks unique (teks_sasaran)
);

-- =========================================================================
-- 3. modul transaksi manajemen risiko (mr) spbe
-- =========================================================================

create table mr_konteks (
    id number generated always as identity,
    layanan_id number not null,
    nama_instansi varchar2(191 char) not null,
    nama_upr varchar2(191 char) not null,
    tugas_upr varchar2(4000 char),
    fungsi_upr varchar2(4000 char),
    tahun_penilaian number(4,0) not null,
    tahun_pelaksanaan number(4,0),
    selera_risiko number(3,0) default 16 not null,
    created_by number not null,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    deleted_at timestamp,
    deleted_by number,
    constraint pk_mr_konteks primary key (id),
    -- [FIX KONFLIK #1]: Diubah dari unique(layanan_id) menjadi unique(layanan_id, tahun_penilaian)
    -- sesuai migrasi 2025_01_01_000014 dan konsisten dengan mpn_konteks, mpr_konteks, & mkb_konteks.
    constraint uq_mr_konteks_lay_tahun unique (layanan_id, tahun_penilaian),
    constraint fk_konteks_layanan foreign key (layanan_id) references layanans(id) on delete cascade,
    constraint fk_konteks_user foreign key (created_by) references users(id) on delete cascade,
    constraint fk_konteks_deleted_by foreign key (deleted_by) references users(id) on delete set null
);

create table mr_sasaran_upr (
    id number generated always as identity,
    mr_konteks_id number not null,
    ref_sasaran_nasional_id number,
    sasaran_upr varchar2(4000 char),
    urutan number(5,0) default 0 not null,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    deleted_at timestamp,
    constraint pk_mr_sasaran_upr primary key (id),
    constraint fk_sasaran_upr_konteks foreign key (mr_konteks_id) references mr_konteks(id) on delete cascade,
    constraint fk_sasaran_upr_ref foreign key (ref_sasaran_nasional_id) references ref_sasaran_nasional(id) on delete set null
);

create table mr_struktur_pelaksana (
    id number generated always as identity,
    mr_konteks_id number not null,
    pemilik_risiko varchar2(191 char),
    koordinator_risiko varchar2(191 char),
    pengelola_risiko varchar2(4000 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_struktur_pelaksana primary key (id),
    constraint uq_struktur_konteks unique (mr_konteks_id),
    constraint fk_struktur_konteks foreign key (mr_konteks_id) references mr_konteks(id) on delete cascade
);

create table mr_indikator_kinerja (
    id number generated always as identity,
    mr_sasaran_upr_id number not null,
    indikator_kinerja varchar2(191 char),
    target_kinerja varchar2(191 char),
    urutan number(5,0) default 0 not null,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    deleted_at timestamp,
    constraint pk_indikator_kinerja primary key (id),
    constraint fk_indikator_sasaran foreign key (mr_sasaran_upr_id) references mr_sasaran_upr(id) on delete cascade
);

create table mr_risiko (
    id number generated always as identity,
    mr_konteks_id number not null,
    mr_sasaran_upr_id number,
    kategori_risiko varchar2(191 char),
    sasaran_pembangunan_nasional_snapshot varchar2(4000 char),
    sasaran_upr_snapshot varchar2(4000 char),
    indikator_kinerja_snapshot varchar2(191 char),
    kode_risiko varchar2(191 char) not null,
    peristiwa_risiko varchar2(4000 char) not null,
    penyebab varchar2(4000 char),
    dampak varchar2(4000 char),
    area_dampak varchar2(100 char),
    level_kemungkinan number(2,0),
    level_dampak number(2,0),
    besaran_risiko number(3,0),
    prioritas_risiko number(5,0),
    created_by number,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    deleted_at timestamp,
    deleted_by number,
    constraint pk_mr_risiko primary key (id),
    constraint uq_risiko_kode unique (mr_konteks_id, kode_risiko),
    constraint fk_risiko_konteks foreign key (mr_konteks_id) references mr_konteks(id) on delete cascade,
    constraint fk_risiko_sasaran foreign key (mr_sasaran_upr_id) references mr_sasaran_upr(id) on delete set null,
    constraint fk_risiko_user foreign key (created_by) references users(id) on delete set null,
    constraint fk_risiko_deleted_by foreign key (deleted_by) references users(id) on delete set null,
    -- [FIX KONFLIK #4]: Disesuaikan dengan Title Case pada migrasi 2025_01_01_000007
    constraint chk_area_dampak check (area_dampak in ('Penurunan Reputasi', 'Keuangan', 'Gangguan Terhadap Layanan Organisasi', 'Penurunan Kinerja'))
);

create table mr_risiko_perlakuan (
    id number generated always as identity,
    mr_risiko_id number not null,
    keputusan_perlakuan varchar2(50 char),
    deskripsi_detail_perlakuan varchar2(4000 char),
    waktu_rencana_perlakuan varchar2(191 char),
    penanggung_jawab varchar2(191 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mr_risiko_perlakuan primary key (id),
    constraint uq_perlakuan_risiko unique (mr_risiko_id),
    constraint fk_perlakuan_risiko foreign key (mr_risiko_id) references mr_risiko(id) on delete cascade,
    -- [FIX KONFLIK #4]: Disesuaikan dengan kapitalisasi pada migrasi 2025_01_01_000008
    constraint chk_keputusan_perlakuan check (keputusan_perlakuan in ('Menerima risiko', 'Mengurangi risiko', 'Membagi risiko', 'Menghindari risiko'))
);

create table mr_risiko_residual (
    id number generated always as identity,
    mr_risiko_id number not null,
    level_kemungkinan number(2,0),
    level_dampak number(2,0),
    besaran_risiko number(3,0),
    keterangan_residual varchar2(4000 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mr_risiko_residual primary key (id),
    constraint uq_residual_risiko unique (mr_risiko_id),
    constraint fk_residual_risiko foreign key (mr_risiko_id) references mr_risiko(id) on delete cascade
);

create table mr_kolom_tambahan (
    id number generated always as identity,
    mr_risiko_id number not null,
    layanan_pendukung varchar2(191 char),
    layanan_prioritas varchar2(50 char),
    pemilik_layanan varchar2(50 char),
    strategis_atau_operasional varchar2(50 char),
    lintas_sektor number(1) default 0 not null,
    ippd_terkait varchar2(191 char),
    membutuhkan_perubahan number(1) default 0 not null,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mr_kolom_tambahan primary key (id),
    constraint uq_kolom_tambahan_risiko unique (mr_risiko_id),
    constraint fk_kolom_tambahan_risiko foreign key (mr_risiko_id) references mr_risiko(id) on delete cascade,
    -- [FIX KONFLIK #4]: Disesuaikan dengan kapitalisasi pada migrasi 2025_01_01_000010 & LayananDigitalIndex.php
    constraint chk_layanan_prioritas check (layanan_prioritas in ('Prioritas', 'Tematik', 'Instansional')),
    constraint chk_pemilik_layanan check (pemilik_layanan in ('Pusat', 'Instansi lain', 'Milik sendiri')),
    constraint chk_strategis_operasional check (strategis_atau_operasional in ('Strategis', 'Operasional'))
);

create table mr_layanan_digital (
    id number generated always as identity,
    mr_risiko_id number not null,
    perlu_mkb number(1),
    pic varchar2(191 char),
    target_waktu_penyusunan varchar2(191 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mr_layanan_digital primary key (id),
    -- [FIX KONFLIK #2]: Ditambahkan unique constraint pada mr_risiko_id karena di aplikasi (MrRisiko::layananDigital hasOne)
    -- dan LayananDigitalIndex::updateOrCreate(['mr_risiko_id' => ...]) relasinya adalah 1:1 terhadap mr_risiko.
    constraint uq_layanan_digital_risiko unique (mr_risiko_id),
    constraint fk_layanan_digital_risiko foreign key (mr_risiko_id) references mr_risiko(id) on delete cascade
);

create table mr_pemantauan_risiko (
    id number generated always as identity,
    mr_risiko_id number not null,
    periode varchar2(50 char) not null,
    tahun number(4,0) not null,
    hasil_pelaksanaan varchar2(4000 char),
    data_dukung_catatan varchar2(4000 char),
    link_bukti_dukung varchar2(2048 char),
    created_by number,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    deleted_at timestamp,
    constraint pk_mr_pemantauan_risiko primary key (id),
    constraint uq_pemantauan unique (mr_risiko_id, periode, tahun),
    constraint fk_pemantauan_risiko foreign key (mr_risiko_id) references mr_risiko(id) on delete cascade,
    constraint fk_pemantauan_user foreign key (created_by) references users(id) on delete set null,
    constraint chk_periode check (periode in ('semester_1', 'semester_2'))
);

create table mr_lampiran (
    id number generated always as identity,
    lampirable_type varchar2(191 char) not null,
    lampirable_id number not null,
    nama_file varchar2(191 char) not null,
    path_file varchar2(191 char) not null,
    mime_type varchar2(191 char),
    ukuran_kb number(10,0),
    uploaded_by number,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    deleted_at timestamp,
    constraint pk_mr_lampiran primary key (id),
    constraint fk_lampiran_user foreign key (uploaded_by) references users(id) on delete set null
);

-- =========================================================================
-- 4. modul transaksi manajemen pengetahuan (mpn)
-- =========================================================================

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

-- =========================================================================
-- 5. modul manajemen perubahan (mpr)
-- catatan: nama tabel ref_kegiatan_strategi_organisasi (32 karakter)
-- membutuhkan oracle 12.2+ (batas identifier 128 byte).
-- =========================================================================

-- ---- 5.1 tabel referensi mpr ----

create table ref_klasifikasi_perubahan (
    id number generated always as identity,
    nama varchar2(191 char) not null,
    deskripsi varchar2(4000 char),
    wajib_analisis_dampak number(1) default 0 not null,
    wajib_persetujuan number(1) default 0 not null,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_ref_klasifikasi_perub primary key (id),
    constraint uq_ref_klasifikasi_nama unique (nama)
);

create table ref_lingkup_perubahan (
    id number generated always as identity,
    nama varchar2(191 char) not null,
    deskripsi varchar2(4000 char),
    butuh_analisis_teknis number(1) default 0 not null,
    butuh_analisis_organisasi number(1) default 0 not null,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_ref_lingkup_perubahan primary key (id),
    constraint uq_ref_lingkup_nama unique (nama)
);

create table ref_area_dampak_org (
    id number generated always as identity,
    nama varchar2(191 char) not null,
    urutan number(5,0) default 0 not null,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_ref_area_dampak_org primary key (id),
    constraint uq_ref_area_dampak_nama unique (nama)
);

create table ref_indikator_area_dampak (
    id number generated always as identity,
    ref_area_dampak_org_id number not null,
    teks varchar2(4000 char) not null,
    urutan number(5,0) default 0 not null,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_ref_ind_area_dampak primary key (id),
    constraint fk_ref_ind_area_dampak_area foreign key (ref_area_dampak_org_id) references ref_area_dampak_org(id) on delete cascade
);

create table ref_ukuran_kompleksitas (
    id number generated always as identity,
    nama varchar2(191 char) not null,
    definisi varchar2(4000 char),
    bobot number(3,0) not null, -- tidak ada=0, rendah=1, sedang=2, tinggi=3
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_ref_ukuran_kompleks primary key (id),
    constraint uq_ref_ukuran_nama unique (nama)
);

create table ref_strategi_it (
    id number generated always as identity,
    nama varchar2(191 char) not null,
    deskripsi varchar2(4000 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_ref_strategi_it primary key (id),
    constraint uq_ref_strategi_it_nama unique (nama)
);

create table ref_strategi_organisasi (
    id number generated always as identity,
    nama varchar2(191 char) not null,
    deskripsi varchar2(4000 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_ref_strategi_org primary key (id),
    constraint uq_ref_strategi_org_nama unique (nama)
);

create table ref_kegiatan_strategi_organisasi (
    id number generated always as identity,
    ref_strategi_organisasi_id number not null,
    no number(3,0) not null,
    teks varchar2(4000 char) not null,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_ref_keg_strat_org primary key (id),
    constraint uq_ref_keg_strat_org_no unique (ref_strategi_organisasi_id, no),
    constraint fk_ref_keg_strat_org foreign key (ref_strategi_organisasi_id) references ref_strategi_organisasi(id) on delete cascade
);

create table ref_kategori_stakeholder (
    id number generated always as identity,
    nama varchar2(191 char) not null,
    deskripsi varchar2(4000 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_ref_kat_stakeholder primary key (id),
    constraint uq_ref_kat_stake_nama unique (nama)
);

create table ref_jenis_resistensi (
    id number generated always as identity,
    nama varchar2(191 char) not null,
    deskripsi varchar2(4000 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_ref_jenis_resistensi primary key (id),
    constraint uq_ref_jenis_resist_nama unique (nama)
);

create table ref_tingkat_resistensi (
    id number generated always as identity,
    nama varchar2(191 char) not null,
    deskripsi varchar2(4000 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_ref_tingkat_resist primary key (id),
    constraint uq_ref_tingkat_res_nama unique (nama)
);

-- ---- 5.2 tabel inti mpr ----

create table mpr_konteks (
    id number generated always as identity,
    layanan_id number not null,
    nama_instansi varchar2(191 char) not null,
    nama_opd_terkait varchar2(191 char),
    tahun_penilaian number(4,0) not null,
    periode_perencanaan varchar2(191 char),
    created_by number not null,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    deleted_at timestamp,
    deleted_by number,
    constraint pk_mpr_konteks primary key (id),
    constraint uq_mpr_konteks_lay_tahun unique (layanan_id, tahun_penilaian),
    constraint fk_mpr_konteks_layanan foreign key (layanan_id) references layanans(id) on delete cascade,
    constraint fk_mpr_konteks_user foreign key (created_by) references users(id) on delete cascade,
    constraint fk_mpr_konteks_deleted_by foreign key (deleted_by) references users(id) on delete set null
);

create table mpr_analisis_prioritas (
    id number generated always as identity,
    mpr_konteks_id number not null,
    nama_layanan_prioritas varchar2(191 char) not null, -- snapshot otomatis dari layanans.nama_layanan
    kondisi_perlu_berubah varchar2(4000 char) not null,
    as_is varchar2(4000 char),
    to_be varchar2(4000 char),
    prioritas number(5,0),
    urutan number(5,0) default 0 not null,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mpr_analisis_prioritas primary key (id),
    constraint fk_mpr_anal_prio_konteks foreign key (mpr_konteks_id) references mpr_konteks(id) on delete cascade
);

create table mpr_prioritas_aspek (
    id number generated always as identity,
    mpr_analisis_prioritas_id number not null,
    ref_aspek_pemdi_id number not null,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mpr_prioritas_aspek primary key (id),
    constraint uq_mpr_prio_aspek unique (mpr_analisis_prioritas_id, ref_aspek_pemdi_id),
    constraint fk_mpr_prio_aspek_prio foreign key (mpr_analisis_prioritas_id) references mpr_analisis_prioritas(id) on delete cascade,
    constraint fk_mpr_prio_aspek_aspek foreign key (ref_aspek_pemdi_id) references ref_aspek_pemdi(id) on delete cascade
);

create table mpr_prioritas_indikator (
    id number generated always as identity,
    mpr_analisis_prioritas_id number not null,
    ref_indikator_pemdi_id number not null,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mpr_prioritas_indikator primary key (id),
    constraint uq_mpr_prio_ind unique (mpr_analisis_prioritas_id, ref_indikator_pemdi_id),
    constraint fk_mpr_prio_ind_prio foreign key (mpr_analisis_prioritas_id) references mpr_analisis_prioritas(id) on delete cascade,
    constraint fk_mpr_prio_ind_ind foreign key (ref_indikator_pemdi_id) references ref_indikator_pemdi(id) on delete cascade
);

create table mpr_perubahan (
    id number generated always as identity,
    mpr_konteks_id number not null,
    mpr_analisis_prioritas_id number,
    id_perubahan varchar2(100 char) not null,
    nama_layanan_digital varchar2(191 char) not null,
    is_layanan_prioritas number(1) default 0 not null,
    detail_perubahan varchar2(4000 char) not null,
    unit_pemohon varchar2(191 char),
    ref_klasifikasi_perubahan_id number not null,
    ref_lingkup_perubahan_id number not null,
    created_by number,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    deleted_at timestamp,
    deleted_by number,
    constraint pk_mpr_perubahan primary key (id),
    constraint uq_mpr_perubahan_id_perub unique (id_perubahan),
    constraint fk_mpr_perubahan_konteks foreign key (mpr_konteks_id) references mpr_konteks(id) on delete cascade,
    constraint fk_mpr_perubahan_prio foreign key (mpr_analisis_prioritas_id) references mpr_analisis_prioritas(id) on delete set null,
    constraint fk_mpr_perubahan_klasif foreign key (ref_klasifikasi_perubahan_id) references ref_klasifikasi_perubahan(id),
    constraint fk_mpr_perubahan_lingkup foreign key (ref_lingkup_perubahan_id) references ref_lingkup_perubahan(id),
    constraint fk_mpr_perubahan_user foreign key (created_by) references users(id) on delete set null,
    constraint fk_mpr_perubahan_deleted_by foreign key (deleted_by) references users(id) on delete set null
);

create index idx_mpr_perubahan_konteks on mpr_perubahan(mpr_konteks_id);

create table mpr_analisis_risiko (
    id number generated always as identity,
    mpr_perubahan_id number not null,
    layanan_id number not null, -- denormalisasi, ditimpa observer dari perubahan->konteks->layanan_id
    kode_risiko varchar2(100 char) not null,
    sumber_risiko varchar2(20 char) default 'baru' not null,
    mr_risiko_id number,
    risiko varchar2(4000 char) not null,
    penyebab varchar2(4000 char),
    level_kemungkinan number(3,0),
    level_dampak number(3,0),
    besaran_risiko number(3,0),
    perencanaan_keberlangsungan varchar2(4000 char),
    created_by number,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    deleted_at timestamp,
    deleted_by number,
    constraint pk_mpr_analisis_risiko primary key (id),
    constraint fk_mpr_risiko_perubahan foreign key (mpr_perubahan_id) references mpr_perubahan(id) on delete cascade,
    constraint fk_mpr_risiko_layanan foreign key (layanan_id) references layanans(id) on delete cascade,
    constraint fk_mpr_risiko_mr_risiko foreign key (mr_risiko_id) references mr_risiko(id) on delete set null,
    constraint fk_mpr_risiko_user foreign key (created_by) references users(id) on delete set null,
    constraint fk_mpr_risiko_deleted_by foreign key (deleted_by) references users(id) on delete set null,
    constraint chk_mpr_sumber_risiko check (sumber_risiko in ('baru', 'dari_mr'))
);

-- index biasa (bukan unique): keunikan kode_risiko ditegakkan di aplikasi karena soft delete
create index idx_mpr_risiko_lay_kode on mpr_analisis_risiko(layanan_id, kode_risiko);

create table mpr_analisis_organisasi (
    id number generated always as identity,
    mpr_perubahan_id number not null,
    ref_ukuran_kompleksitas_id number,
    rekomendasi varchar2(4000 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mpr_analisis_organisasi primary key (id),
    constraint uq_mpr_anal_org_perubahan unique (mpr_perubahan_id),
    constraint fk_mpr_anal_org_perubahan foreign key (mpr_perubahan_id) references mpr_perubahan(id) on delete cascade,
    constraint fk_mpr_anal_org_ukuran foreign key (ref_ukuran_kompleksitas_id) references ref_ukuran_kompleksitas(id) on delete set null
);

create table mpr_org_area (
    id number generated always as identity,
    mpr_analisis_organisasi_id number not null,
    ref_area_dampak_org_id number not null,
    ref_ukuran_kompleksitas_id number,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mpr_org_area primary key (id),
    constraint uq_mpr_org_area unique (mpr_analisis_organisasi_id, ref_area_dampak_org_id),
    constraint fk_mpr_org_area_analisis foreign key (mpr_analisis_organisasi_id) references mpr_analisis_organisasi(id) on delete cascade,
    constraint fk_mpr_org_area_area foreign key (ref_area_dampak_org_id) references ref_area_dampak_org(id),
    constraint fk_mpr_org_area_ukuran foreign key (ref_ukuran_kompleksitas_id) references ref_ukuran_kompleksitas(id) on delete set null
);

create table mpr_org_area_indikator (
    id number generated always as identity,
    mpr_org_area_id number not null,
    ref_indikator_area_dampak_id number not null,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mpr_org_area_indikator primary key (id),
    constraint uq_mpr_org_ind unique (mpr_org_area_id, ref_indikator_area_dampak_id),
    constraint fk_mpr_org_ind_area foreign key (mpr_org_area_id) references mpr_org_area(id) on delete cascade,
    constraint fk_mpr_org_ind_indikator foreign key (ref_indikator_area_dampak_id) references ref_indikator_area_dampak(id) on delete cascade
);

create table mpr_persetujuan (
    id number generated always as identity,
    mpr_perubahan_id number not null,
    tahap varchar2(30 char) not null,
    status varchar2(30 char),
    pic_penyetuju varchar2(191 char),
    catatan varchar2(4000 char),
    tanggal date,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mpr_persetujuan primary key (id),
    constraint uq_mpr_persetujuan_tahap unique (mpr_perubahan_id, tahap),
    constraint fk_mpr_persetujuan_perub foreign key (mpr_perubahan_id) references mpr_perubahan(id) on delete cascade,
    constraint chk_mpr_persetujuan_tahap check (tahap in ('analisis_teknis', 'analisis_organisasi', 'pelaksanaan')),
    constraint chk_mpr_persetujuan_status check (status in ('Disetujui', 'Tidak Disetujui'))
);

-- ---- 5.3 formulir 3, 4, 5 ----

create table mpr_implementasi (
    id number generated always as identity,
    mpr_perubahan_id number not null,
    tanggal_mulai date,
    tanggal_selesai date,
    jangka_waktu varchar2(191 char),
    pic_implementasi varchar2(191 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mpr_implementasi primary key (id),
    constraint uq_mpr_impl_perubahan unique (mpr_perubahan_id),
    constraint fk_mpr_impl_perubahan foreign key (mpr_perubahan_id) references mpr_perubahan(id) on delete cascade
);

create table mpr_sumber_daya (
    id number generated always as identity,
    mpr_perubahan_id number not null,
    jenis varchar2(191 char) not null,
    deskripsi varchar2(4000 char) not null,
    alokasi_anggaran number(15,2),
    skema_pembiayaan varchar2(191 char),
    pic varchar2(191 char),
    urutan number(5,0) default 0 not null,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mpr_sumber_daya primary key (id),
    constraint fk_mpr_sumber_daya_perub foreign key (mpr_perubahan_id) references mpr_perubahan(id) on delete cascade
);

create table mpr_indikator_keberhasilan (
    id number generated always as identity,
    mpr_perubahan_id number not null,
    indikator varchar2(4000 char) not null,
    satuan varchar2(191 char),
    target number(12,4),
    realisasi number(12,4),
    urutan number(5,0) default 0 not null,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mpr_ind_keberhasilan primary key (id),
    constraint fk_mpr_ik_perubahan foreign key (mpr_perubahan_id) references mpr_perubahan(id) on delete cascade
);

create table mpr_strategi (
    id number generated always as identity,
    mpr_perubahan_id number not null,
    ref_strategi_it_id number,
    deskripsi_strategi_it varchar2(4000 char),
    rollback_plan varchar2(4000 char),
    ref_strategi_organisasi_id number,
    detail_strategi_organisasi varchar2(4000 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mpr_strategi primary key (id),
    constraint uq_mpr_strategi_perubahan unique (mpr_perubahan_id),
    constraint fk_mpr_strategi_perubahan foreign key (mpr_perubahan_id) references mpr_perubahan(id) on delete cascade,
    constraint fk_mpr_strategi_it foreign key (ref_strategi_it_id) references ref_strategi_it(id) on delete set null,
    constraint fk_mpr_strategi_org foreign key (ref_strategi_organisasi_id) references ref_strategi_organisasi(id) on delete set null
);

create table mpr_stakeholder (
    id number generated always as identity,
    mpr_perubahan_id number not null,
    nama_stakeholder varchar2(191 char) not null,
    ref_kategori_stakeholder_id number,
    ref_jenis_resistensi_id number,
    ref_tingkat_resistensi_id number,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mpr_stakeholder primary key (id),
    constraint fk_mpr_stake_perubahan foreign key (mpr_perubahan_id) references mpr_perubahan(id) on delete cascade,
    constraint fk_mpr_stake_kategori foreign key (ref_kategori_stakeholder_id) references ref_kategori_stakeholder(id) on delete set null,
    constraint fk_mpr_stake_jenis foreign key (ref_jenis_resistensi_id) references ref_jenis_resistensi(id) on delete set null,
    constraint fk_mpr_stake_tingkat foreign key (ref_tingkat_resistensi_id) references ref_tingkat_resistensi(id) on delete set null
);

create table mpr_komunikasi (
    id number generated always as identity,
    mpr_perubahan_id number not null,
    informasi varchar2(4000 char) not null,
    pengirim varchar2(191 char),
    target_audiens varchar2(191 char),
    media_komunikasi varchar2(191 char),
    periode_komunikasi varchar2(191 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mpr_komunikasi primary key (id),
    constraint fk_mpr_komunikasi_perub foreign key (mpr_perubahan_id) references mpr_perubahan(id) on delete cascade
);

create table mpr_pelatihan (
    id number generated always as identity,
    mpr_perubahan_id number not null,
    nama_pelatihan varchar2(191 char) not null,
    target_peserta varchar2(191 char),
    target_jumlah number(10,0),
    metode_pelatihan varchar2(191 char),
    tanggal_pelaksanaan date,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mpr_pelatihan primary key (id),
    constraint fk_mpr_pelatihan_perub foreign key (mpr_perubahan_id) references mpr_perubahan(id) on delete cascade
);

create table mpr_evaluasi (
    id number generated always as identity,
    mpr_perubahan_id number not null,
    hasil varchar2(30 char),
    lesson_learned varchar2(4000 char),
    rekomendasi_solusi varchar2(4000 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mpr_evaluasi primary key (id),
    constraint uq_mpr_evaluasi_perubahan unique (mpr_perubahan_id),
    constraint fk_mpr_evaluasi_perubahan foreign key (mpr_perubahan_id) references mpr_perubahan(id) on delete cascade,
    constraint chk_mpr_evaluasi_hasil check (hasil in ('Berhasil', 'Tidak Berhasil'))
);

create table mpr_logbook (
    id number generated always as identity,
    mpr_perubahan_id number not null,
    unit_pelaksana varchar2(191 char),
    pic_pelaksana varchar2(191 char),
    tanggal_mulai date,
    tanggal_selesai date,
    catatan varchar2(4000 char),
    bukti_url varchar2(191 char),
    status_perubahan varchar2(30 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mpr_logbook primary key (id),
    constraint uq_mpr_logbook_perubahan unique (mpr_perubahan_id),
    constraint fk_mpr_logbook_perubahan foreign key (mpr_perubahan_id) references mpr_perubahan(id) on delete cascade,
    constraint chk_mpr_logbook_status check (status_perubahan in ('Berhasil', 'Gagal', 'Dibatalkan'))
);

-- =========================================================================
-- 6. modul manajemen keberlangsungan bisnis (mkb - bcp/drp) — sprint 4
-- =========================================================================

-- ---- 6.1 tabel referensi mkb (formulir 9 - bia 1.0) ----

create table ref_kriteria_bia (
    id number generated always as identity,
    kategori varchar2(50 char) not null,
    no_urut number(3,0) not null,
    urutan_global number(3,0) not null,
    kriteria varchar2(4000 char) not null,
    bobot number(3,0) not null,
    opsi_pilihan varchar2(4000 char) not null, -- json daftar opsi & skor (100/80/60/40/20/0)
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_ref_kriteria_bia primary key (id),
    constraint uq_ref_kriteria_bia_urut unique (urutan_global),
    constraint uq_ref_kriteria_bia_kat_no unique (kategori, no_urut),
    constraint chk_ref_kriteria_bia_kat check (kategori in (
        'dampak_operasional',
        'ketergantungan_pengguna',
        'solusi_alternatif',
        'ketergantungan_sistem'
    ))
);

-- ---- 6.2 tahap 1: penetapan konteks (formulir 1 s/d 8.5) ----

-- formulir 1. penetapan ruang lingkup & konteks mkb
create table mkb_konteks (
    id number generated always as identity,
    layanan_id number not null,
    tahun_penilaian number(4,0) not null,
    nama_instansi varchar2(191 char) not null,
    id_layanan_prioritas varchar2(100 char),
    nama_layanan_prioritas varchar2(191 char),
    deskripsi_layanan varchar2(4000 char),
    ruang_lingkup_layanan varchar2(4000 char),
    jenis_layanan varchar2(50 char),
    kategori_layanan varchar2(50 char),
    pengguna_utama varchar2(100 char),
    jumlah_pengguna varchar2(191 char),
    target_ola varchar2(4000 char),
    keterkaitan_ekosistem_pemdi varchar2(10 char),
    ekosistem_pemdi varchar2(191 char),
    deskripsi_ekosistem_pemdi varchar2(4000 char),
    created_by number not null,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    deleted_at timestamp,
    deleted_by number,
    constraint pk_mkb_konteks primary key (id),
    constraint uq_mkb_konteks_lay_tahun unique (layanan_id, tahun_penilaian),
    constraint fk_mkb_konteks_layanan foreign key (layanan_id) references layanans(id) on delete cascade,
    constraint fk_mkb_konteks_user foreign key (created_by) references users(id) on delete cascade,
    constraint fk_mkb_konteks_deleted_by foreign key (deleted_by) references users(id) on delete set null,
    constraint chk_mkb_jenis_layanan check (jenis_layanan in (
        'Publik',
        'Administrasi Pemerintahan',
        'Pendukung'
    )),
    constraint chk_mkb_kategori_layanan check (kategori_layanan in (
        'Sangat Kritis',
        'Kritis',
        'Menengah',
        'Rendah',
        'Tidak Kritis'
    )),
    constraint chk_mkb_pengguna_utama check (pengguna_utama in (
        'Masyarakat Umum',
        'Internal Pemda / OPD Lain',
        'Internal OPD',
        'Eksternal / KLDI Lain'
    )),
    constraint chk_mkb_kait_ekosistem check (keterkaitan_ekosistem_pemdi in ('Ya', 'Tidak'))
);

-- formulir 2, 3, 4, 5. struktur tim & pelaksana mkb
create table mkb_tim (
    id number generated always as identity,
    mkb_konteks_id number not null,
    jenis_tim varchar2(50 char) not null,
    urutan number(5,0) default 1 not null,
    nama varchar2(191 char) not null,
    jabatan_tanggung_jawab varchar2(191 char) not null,
    wewenang varchar2(4000 char) not null,
    uraian_tugas varchar2(4000 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mkb_tim primary key (id),
    constraint fk_mkb_tim_konteks foreign key (mkb_konteks_id) references mkb_konteks(id) on delete cascade,
    constraint chk_mkb_jenis_tim check (jenis_tim in (
        'tim_mkb',
        'tanggap_insiden',
        'pemulihan_layanan',
        'operasional'
    ))
);

create index idx_mkb_tim_konteks_jenis on mkb_tim(mkb_konteks_id, jenis_tim);

-- formulir 6. rencana komunikasi internal, eksternal, regulator dan publik
create table mkb_rencana_komunikasi (
    id number generated always as identity,
    mkb_konteks_id number not null,
    urutan number(5,0) default 1 not null,
    informasi_disampaikan varchar2(4000 char) not null,
    kategori_komunikasi varchar2(50 char) not null,
    pengirim varchar2(191 char) not null,
    penerima varchar2(191 char) not null,
    media_komunikasi varchar2(191 char) not null,
    waktu_frekuensi varchar2(191 char) not null,
    aktivitas varchar2(191 char) not null,
    tujuan varchar2(4000 char) not null,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mkb_renc_komunikasi primary key (id),
    constraint fk_mkb_renc_kom_konteks foreign key (mkb_konteks_id) references mkb_konteks(id) on delete cascade
);

-- formulir 7. daftar kontak internal dan eksternal
create table mkb_kontak (
    id number generated always as identity,
    mkb_konteks_id number not null,
    jenis_kontak varchar2(30 char) default 'internal' not null,
    urutan number(5,0) default 1 not null,
    nama varchar2(191 char) not null,
    jabatan varchar2(191 char) not null,
    organisasi varchar2(191 char) not null,
    alamat varchar2(4000 char),
    telepon varchar2(50 char),
    email varchar2(191 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mkb_kontak primary key (id),
    constraint fk_mkb_kontak_konteks foreign key (mkb_konteks_id) references mkb_konteks(id) on delete cascade,
    constraint chk_mkb_jenis_kontak check (jenis_kontak in ('internal', 'eksternal'))
);

-- formulir 8.1 (sdm), 8.2 (fasilitas operasional), 8.3 (tik), 8.5 (eksternal ti)
create table mkb_sumber_daya (
    id number generated always as identity,
    mkb_konteks_id number not null,
    kategori varchar2(50 char) not null,
    urutan number(5,0) default 1 not null,
    nama_sumber_daya varchar2(191 char) not null,
    kuantitas varchar2(191 char) not null,
    sumber_penyedia varchar2(191 char) not null,
    strategi_mitigasi varchar2(4000 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mkb_sumber_daya primary key (id),
    constraint fk_mkb_sumber_daya_konteks foreign key (mkb_konteks_id) references mkb_konteks(id) on delete cascade,
    constraint chk_mkb_kat_sumber_daya check (kategori in (
        'sdm',
        'fasilitas_operasional',
        'tik',
        'eksternal_ti'
    ))
);

create index idx_mkb_sd_konteks_kat on mkb_sumber_daya(mkb_konteks_id, kategori);

-- formulir 8.4. keperluan akses ke sistem tik
create table mkb_akses_tik (
    id number generated always as identity,
    mkb_konteks_id number not null,
    urutan number(5,0) default 1 not null,
    sistem_tik varchar2(191 char) not null,
    tipe_akses varchar2(191 char) not null,
    komentar varchar2(4000 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mkb_akses_tik primary key (id),
    constraint fk_mkb_akses_tik_konteks foreign key (mkb_konteks_id) references mkb_konteks(id) on delete cascade
);

-- ---- 6.3 tahap 2: analisis dampak bisnis / bia (formulir 9 & 10) ----

-- formulir 9 (header). kriteria kritikalitas layanan (bia 1.0)
create table mkb_kritikalitas (
    id number generated always as identity,
    mkb_konteks_id number not null,
    nama_layanan_tik varchar2(191 char),
    instansi varchar2(191 char),
    layanan_pendukung varchar2(191 char),
    skor_dampak_operasional number(6,2) default 0 not null,
    skor_ketergantungan_pengguna number(6,2) default 0 not null,
    skor_solusi_alternatif number(6,2) default 0 not null,
    skor_ketergantungan_sistem number(6,2) default 0 not null,
    total_nilai number(6,2) default 0 not null,
    persentase_nilai number(5,2) default 0 not null,
    kesimpulan varchar2(30 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mkb_kritikalitas primary key (id),
    constraint uq_mkb_kritikalitas_konteks unique (mkb_konteks_id),
    constraint fk_mkb_kritikalitas_konteks foreign key (mkb_konteks_id) references mkb_konteks(id) on delete cascade,
    constraint chk_mkb_krit_kesimpulan check (kesimpulan in ('DRP', 'BCP', 'NON BCP/DRP'))
);

-- formulir 9 (detail 30 kriteria). jawaban penilaian kritikalitas (bia 1.0)
create table mkb_kritikalitas_detail (
    id number generated always as identity,
    mkb_kritikalitas_id number not null,
    ref_kriteria_bia_id number not null,
    pilihan varchar2(100 char) not null,
    skor_pilihan number(3,0) not null,
    bobot number(3,0) not null,
    nilai_tertimbang number(5,2) not null,
    keterangan varchar2(4000 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mkb_kritikalitas_detail primary key (id),
    constraint uq_mkb_krit_det_item unique (mkb_kritikalitas_id, ref_kriteria_bia_id),
    constraint fk_mkb_krit_det_header foreign key (mkb_kritikalitas_id) references mkb_kritikalitas(id) on delete cascade,
    constraint fk_mkb_krit_det_ref foreign key (ref_kriteria_bia_id) references ref_kriteria_bia(id) on delete cascade
);

-- formulir 10. analisis dampak bisnis (bia 1.1)
create table mkb_analisis_dampak (
    id number generated always as identity,
    mkb_konteks_id number not null,
    urutan number(5,0) default 1 not null,
    potensi_insiden varchar2(4000 char) not null,
    modul_terkait varchar2(191 char),
    mtpd varchar2(100 char),
    rto varchar2(100 char),
    rpo varchar2(100 char),
    mbco varchar2(4000 char),
    kategori_dampak varchar2(50 char),
    prioritas_pemulihan number(5,0),
    dep_manusia varchar2(4000 char),
    dep_informasi_data varchar2(4000 char),
    dep_bangunan_lingkungan varchar2(4000 char),
    dep_fasilitas_peralatan varchar2(4000 char),
    dep_sistem_tik varchar2(4000 char),
    dep_transportasi varchar2(4000 char),
    dep_pembiayaan_anggaran varchar2(4000 char),
    dep_mitra_pemasok varchar2(4000 char),
    kategori_keberlangsungan varchar2(30 char),
    skenario_1 varchar2(4000 char),
    skenario_2 varchar2(4000 char),
    skenario_3 varchar2(4000 char),
    created_by number,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    deleted_at timestamp,
    deleted_by number,
    constraint pk_mkb_analisis_dampak primary key (id),
    constraint fk_mkb_bia_dampak_konteks foreign key (mkb_konteks_id) references mkb_konteks(id) on delete cascade,
    constraint fk_mkb_bia_dampak_user foreign key (created_by) references users(id) on delete set null,
    constraint fk_mkb_bia_dampak_del_by foreign key (deleted_by) references users(id) on delete set null,
    constraint chk_mkb_kat_dampak check (kategori_dampak in (
        'Sangat Tinggi',
        'Tinggi',
        'Menengah',
        'Rendah'
    )),
    constraint chk_mkb_kat_keberlangsungan check (kategori_keberlangsungan in (
        'BCP',
        'DRP',
        'Hybrid'
    ))
);

-- ---- 6.4 tahap 3: strategi keberlangsungan bisnis / bcs (formulir 11) ----

-- formulir 11. strategi / langkah pemulihan
-- [FIX KONFLIK #3]: Tidak menyertakan mkb_konteks_id secara langsung untuk mencegah diamond cascade path
-- (mkb_konteks -> mkb_analisis_dampak -> mkb_strategi_pemulihan). Mengikuti pola MPN & MPR.
create table mkb_strategi_pemulihan (
    id number generated always as identity,
    mkb_analisis_dampak_id number not null,
    urutan number(5,0) default 1 not null,
    jenis_kejadian varchar2(191 char) not null,
    kategori_pemulihan varchar2(30 char),
    metode_pemulihan varchar2(4000 char) not null,
    langkah_pemulihan clob not null,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mkb_strategi_pemulihan primary key (id),
    constraint uq_mkb_strat_pemulihan_bia unique (mkb_analisis_dampak_id),
    constraint fk_mkb_strat_pemulihan_bia foreign key (mkb_analisis_dampak_id) references mkb_analisis_dampak(id) on delete cascade,
    constraint chk_mkb_kat_pemulihan check (kategori_pemulihan in ('BCP', 'DRP', 'Hybrid'))
);

-- ---- 6.5 tahap 4: ujicoba & evaluasi (formulir 12 & 13) ----

-- formulir 12 (header skenario). uji coba manajemen keberlangsungan
-- [FIX KONFLIK #3]: mkb_strategi_pemulihan_id menggunakan ON DELETE SET NULL (sama seperti mpr_perubahan -> mpr_analisis_prioritas)
-- agar tidak terjadi siklus/konflik cascade dengan mkb_konteks_id.
create table mkb_uji_coba (
    id number generated always as identity,
    mkb_konteks_id number not null,
    mkb_strategi_pemulihan_id number,
    kode_referensi varchar2(100 char) not null,
    judul_skenario varchar2(191 char) not null,
    daftar_insiden varchar2(4000 char) not null,
    jenis_kejadian varchar2(191 char),
    tujuan_uji varchar2(4000 char),
    jenis_uji varchar2(191 char),
    tanggal_uji date,
    target_rto varchar2(100 char),
    kriteria_keberhasilan varchar2(4000 char),
    created_by number,
    created_at timestamp default systimestamp,
    updated_at timestamp,
    deleted_at timestamp,
    deleted_by number,
    constraint pk_mkb_uji_coba primary key (id),
    constraint fk_mkb_uji_coba_konteks foreign key (mkb_konteks_id) references mkb_konteks(id) on delete cascade,
    constraint fk_mkb_uji_coba_strategi foreign key (mkb_strategi_pemulihan_id) references mkb_strategi_pemulihan(id) on delete set null,
    constraint fk_mkb_uji_coba_user foreign key (created_by) references users(id) on delete set null,
    constraint fk_mkb_uji_coba_del_by foreign key (deleted_by) references users(id) on delete set null
);

create index idx_mkb_uji_coba_kode on mkb_uji_coba(mkb_konteks_id, kode_referensi);

-- formulir 12 (detail langkah). tahapan pelaksanaan uji coba
create table mkb_uji_coba_langkah (
    id number generated always as identity,
    mkb_uji_coba_id number not null,
    urutan number(5,0) default 1 not null,
    tujuan_langkah varchar2(4000 char) not null,
    waktu_target varchar2(100 char),
    aktivitas varchar2(191 char) not null,
    aksi_detail varchar2(4000 char) not null,
    pic varchar2(191 char),
    output_diharapkan varchar2(4000 char) not null,
    waktu_aktual varchar2(100 char),
    kondisi_aktual varchar2(4000 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mkb_uji_coba_langkah primary key (id),
    constraint fk_mkb_uji_langkah_header foreign key (mkb_uji_coba_id) references mkb_uji_coba(id) on delete cascade
);

-- formulir 13. pembelajaran yang didapat (evaluasi mkb)
-- [FIX KONFLIK #3]: Hanya berelasi ke mkb_uji_coba_id (tanpa mkb_konteks_id redundan), mengikuti pola mpr_evaluasi -> mpr_perubahan.
create table mkb_evaluasi (
    id number generated always as identity,
    mkb_uji_coba_id number not null,
    urutan number(5,0) default 1 not null,
    kode_referensi_uji varchar2(100 char) not null,
    hasil_uji_ringkasan varchar2(4000 char) not null,
    pembelajaran varchar2(4000 char) not null,
    kendala_hambatan varchar2(4000 char),
    rekomendasi_perbaikan varchar2(4000 char) not null,
    jenis_perbaikan varchar2(191 char) not null,
    penanggung_jawab varchar2(191 char) not null,
    target_waktu varchar2(191 char) not null,
    status_tindak_lanjut varchar2(50 char) default 'Direncanakan' not null,
    catatan varchar2(4000 char),
    created_at timestamp default systimestamp,
    updated_at timestamp,
    constraint pk_mkb_evaluasi primary key (id),
    constraint fk_mkb_evaluasi_uji_coba foreign key (mkb_uji_coba_id) references mkb_uji_coba(id) on delete cascade
);

-- =========================================================================
-- 7. modul manajemen relasi pengguna (mrp) — sprint 5
-- =========================================================================

-- ---- 7.1 konteks tahunan mrp per layanan ----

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

-- ---- 7.2 formulir 2: permintaan layanan, tanggapan permintaan, & evaluasi sla ----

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

-- ---- 7.3 formulir 3c: manajemen masalah (dibuat sebelum insiden karena fk 1:n) ----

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

-- ---- 7.4 formulir 3b: manajemen insiden (dibuat sebelum kueri karena fk 1:n) ----
-- [CATATAN DATA MODELER]: mrp_masalah_id menggunakan ON DELETE SET NULL agar tidak terjadi
-- diamond cascade path dengan mrp_konteks_id.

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

-- ---- 7.5 formulir 3a: kueri (pertanyaan, pelaporan, masukan, dan keluhan) & tanggapan ----
-- [CATATAN DATA MODELER]: mrp_insiden_id menggunakan ON DELETE SET NULL agar tidak terjadi
-- diamond cascade path dengan mrp_konteks_id.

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
