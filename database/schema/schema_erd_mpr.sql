-- =========================================================================
-- SCHEMA ERD DATA MODELER — MODUL 3: MANAJEMEN PERUBAHAN (MPR)
-- Topologi Star: Hub Utama = layanans & users (beserta roles)
-- Catatan: Nama tabel ref_kegiatan_strategi_organisasi (32 karakter)
-- membutuhkan Oracle 12.2+ (batas identifier 128 byte).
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
-- 3. modul manajemen perubahan (mpr)
-- =========================================================================

-- ---- 3.1 tabel referensi mpr (termasuk ref_aspek_pemdi & ref_indikator_pemdi) ----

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

-- ---- 3.2 tabel inti mpr (formulir 1 & 2) ----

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
    layanan_id number not null, -- terhubung ke hub layanans (denormalisasi dari perubahan->konteks->layanan_id)
    kode_risiko varchar2(100 char) not null,
    sumber_risiko varchar2(20 char) default 'baru' not null,
    mr_risiko_id number, -- referensi logis lintas modul (tanpa hard FK agar konsisten dengan topologi star)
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
    constraint fk_mpr_risiko_user foreign key (created_by) references users(id) on delete set null,
    constraint fk_mpr_risiko_deleted_by foreign key (deleted_by) references users(id) on delete set null,
    constraint chk_mpr_sumber_risiko check (sumber_risiko in ('baru', 'dari_mr'))
);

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

-- ---- 3.3 formulir 3, 4, 5 ----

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
