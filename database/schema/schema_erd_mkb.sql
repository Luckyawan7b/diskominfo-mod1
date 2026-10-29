-- =========================================================================
-- SCHEMA ERD DATA MODELER — MODUL 4: MANAJEMEN KEBERLANGSUNGAN BISNIS (MKB)
-- Topologi Star: Hub Utama = layanans & users (beserta roles)
-- =========================================================================
-- Catatan Revisi MKB:
--   1. Ditambahkan tabel hub (roles, users, layanans) agar relasi FK utuh
--      saat di-import secara mandiri ke Data Modeler.
--   2. Dihapus mr_layanan_digital_id dari mkb_konteks agar murni mengikuti
--      topologi star (terhubung langsung ke hub layanans, tanpa lintas modul).
--   3. Dilengkapi relasi created_by & deleted_by -> users(id) pada tabel
--      transaksi utama MKB (mkb_konteks, mkb_analisis_dampak, mkb_uji_coba).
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
-- 3. modul manajemen keberlangsungan bisnis (mkb - bcp/drp)
-- =========================================================================

-- ---- 3.1 tabel referensi mkb (formulir 9 - bia 1.0) ----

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

-- ---- 3.2 tahap 1: penetapan konteks (formulir 1 s/d 8.5) ----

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

-- ---- 3.3 tahap 2: analisis dampak bisnis / bia (formulir 9 & 10) ----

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

-- ---- 3.4 tahap 3: strategi keberlangsungan bisnis / bcs (formulir 11) ----

-- formulir 11. strategi / langkah pemulihan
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

-- ---- 3.5 tahap 4: ujicoba & evaluasi (formulir 12 & 13) ----

-- formulir 12 (header skenario). uji coba manajemen keberlangsungan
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
