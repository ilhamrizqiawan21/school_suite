<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        schoolName?: string;
    }>(),
    {
        schoolName: 'Sekolah',
    },
);

const displaySchoolName = computed(() => props.schoolName.toUpperCase());
</script>

<template>
<section class="reference-legalisir">
<div class="sop-poster mb-4">
                            
                            <div class="sop-header-banner">
                                <div class="sop-title-badge">Standar operasional prosedur</div>
                                <h2 class="sop-main-title">Legalisir ijazah &amp; rapor</h2>
                                <div class="sop-quote-box">
                                    <span class="quote-mark">“</span> Layanan Legalisasi Ijazah Cepat, Tepat, Transparan, dan Akuntabel <span class="quote-mark">”</span>
                                </div>
                            </div>

                            
                            <div class="sop-body">
                                
                                
                                <div class="sop-step-row">
                                    <div class="d-flex align-items-center sop-step-row-top">
                                        <div class="sop-pill-num">01</div>
                                        <div class="sop-icon-wrap">
                                            
                                            <svg viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                <rect x="14" y="24" width="72" height="64" rx="6" fill="var(--surface-subtle)" stroke="var(--public-primary)" stroke-width="2.5"></rect>
                                                <rect x="22" y="16" width="56" height="12" rx="3" fill="var(--public-primary)"></rect>
                                                <text x="50" y="25" font-family="'Plus Jakarta Sans', Arial, sans-serif" font-size="7.5" font-weight="800" fill="var(--public-on-deep)" text-anchor="middle" letter-spacing="0.5">TATA USAHA</text>
                                                
                                                <rect x="22" y="36" width="22" height="20" rx="3" fill="var(--info-soft)" stroke="var(--info-soft)" stroke-width="1.5"></rect>
                                                <line x1="33" y1="36" x2="33" y2="56" stroke="var(--public-primary)" stroke-width="1"></line>
                                                <line x1="22" y1="46" x2="44" y2="46" stroke="var(--public-primary)" stroke-width="1"></line>
                                                
                                                <circle cx="68" cy="46" r="10" fill="var(--gold-soft)" stroke="var(--gold)" stroke-width="1.5"></circle>
                                                <polyline points="68,40 68,46 72,46" stroke="var(--gold)" stroke-width="1.5" stroke-linecap="round"></polyline>
                                                
                                                <rect x="18" y="68" width="64" height="16" rx="2" fill="var(--line-strong)"></rect>
                                                <rect x="42" y="62" width="16" height="12" rx="2" fill="var(--public-link)"></rect>
                                            </svg>
                                        </div>
                                    </div>
                                    <div class="sop-content-wrap">
                                        <div class="font-weight-bold mb-1" style="color: var(--public-link); font-size: .875rem;">Kedatangan Pemohon ke Ruang Tata Usaha</div>
                                        <div>Pemohon datang langsung ke ruang <strong>Tata Usaha (TU) {{ displaySchoolName }}</strong> pada hari dan jam kerja yang telah ditentukan, atau dapat mengirimkan <strong>perwakilan resmi</strong>.</div>
                                    </div>
                                </div>

                                
                                <div class="sop-step-row">
                                    <div class="d-flex align-items-center sop-step-row-top">
                                        <div class="sop-pill-num">02</div>
                                        <div class="sop-icon-wrap">
                                            
                                            <svg viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                
                                                <rect x="22" y="14" width="56" height="72" rx="4" fill="var(--public-on-deep)" stroke="var(--public-primary)" stroke-width="2.5"></rect>
                                                <rect x="28" y="20" width="44" height="60" rx="2" fill="var(--info-soft)"></rect>
                                                
                                                <line x1="34" y1="28" x2="66" y2="28" stroke="var(--public-primary)" stroke-width="2.5" stroke-linecap="round"></line>
                                                <line x1="34" y1="36" x2="60" y2="36" stroke="var(--ink-faint)" stroke-width="2" stroke-linecap="round"></line>
                                                <line x1="34" y1="43" x2="66" y2="43" stroke="var(--ink-faint)" stroke-width="2" stroke-linecap="round"></line>
                                                
                                                <g transform="translate(52, 52)">
                                                    <circle cx="16" cy="16" r="14" fill="var(--red)" stroke="var(--red)" stroke-width="1.5"></circle>
                                                    <circle cx="16" cy="16" r="10" fill="var(--red-soft)"></circle>
                                                    <path d="M12 16L15 19L20 13" stroke="var(--red)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                                                </g>
                                            </svg>
                                        </div>
                                    </div>
                                    <div class="sop-content-wrap">
                                        <div class="font-weight-bold mb-1" style="color: var(--public-link); font-size: .875rem;">Penyerahan Dokumen Persyaratan</div>
                                        <div class="mb-1">Pemohon menyerahkan dokumen kelengkapan sesuai ketentuan:</div>
                                        <div class="sop-sub-item">
                                            <span class="sop-badge-num">1</span>
                                            <span><strong>Jika Hadir Sendiri:</strong> Membawa <strong>Ijazah Asli</strong> dan salinan <strong>Fotokopi Ijazah</strong> yang akan dilegalisir (bersih, jelas, dan terbaca).</span>
                                        </div>
                                        <div class="sop-sub-item">
                                            <span class="sop-badge-num">2</span>
                                            <span><strong>Jika Diwakilkan:</strong> Membawa <strong>Ijazah Asli</strong>, <strong>Fotokopi Ijazah</strong>, <strong>Surat Kuasa bermaterai</strong>, dan <strong>Surat SPTJM</strong>.</span>
                                        </div>
                                    </div>
                                </div>

                                
                                <div class="sop-step-row">
                                    <div class="d-flex align-items-center sop-step-row-top">
                                        <div class="sop-pill-num">03</div>
                                        <div class="sop-icon-wrap">
                                            
                                            <svg viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                
                                                <rect x="18" y="24" width="46" height="58" rx="4" fill="var(--public-on-deep)" stroke="var(--ink-faint)" stroke-width="2"></rect>
                                                <rect x="22" y="30" width="38" height="6" rx="1" fill="var(--public-primary)"></rect>
                                                <line x1="24" y1="44" x2="56" y2="44" stroke="var(--line-strong)" stroke-width="2" stroke-linecap="round"></line>
                                                <line x1="24" y1="52" x2="52" y2="52" stroke="var(--line-strong)" stroke-width="2" stroke-linecap="round"></line>
                                                <line x1="24" y1="60" x2="48" y2="60" stroke="var(--line-strong)" stroke-width="2" stroke-linecap="round"></line>
                                                
                                                <g transform="translate(42, 38)">
                                                    <circle cx="22" cy="22" r="18" fill="var(--gold-soft)" stroke="var(--gold)" stroke-width="3"></circle>
                                                    <circle cx="22" cy="22" r="12" fill="var(--public-on-deep)" opacity="0.6"></circle>
                                                    <path d="M16 22L20 26L28 17" stroke="var(--green)" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"></path>
                                                    <line x1="35" y1="35" x2="50" y2="50" stroke="var(--gold)" stroke-width="5" stroke-linecap="round"></line>
                                                </g>
                                            </svg>
                                        </div>
                                    </div>
                                    <div class="sop-content-wrap">
                                        <div class="font-weight-bold mb-1" style="color: var(--public-link); font-size: .875rem;">Verifikasi Dokumen oleh Petugas TU</div>
                                        <div>Petugas Tata Usaha memeriksa dan memverifikasi keabsahan fisik Ijazah Asli dengan salinan fotokopi, serta mencocokkan data pada <strong>Buku Induk Siswa / Database Sekolah</strong>.</div>
                                    </div>
                                    <div class="sop-estimasi-box">
                                        <div class="sop-estimasi-head">
                                            <i class="fa-regular fa-clock mr-1" aria-hidden="true"></i> Estimasi Waktu
                                            <span class="sop-days">10-15 MENIT</span>
                                        </div>
                                        <div class="sop-estimasi-foot">Layanan Langsung</div>
                                    </div>
                                </div>

                                
                                <div class="sop-step-row">
                                    <div class="d-flex align-items-center sop-step-row-top">
                                        <div class="sop-pill-num">04</div>
                                        <div class="sop-icon-wrap">
                                            
                                            <svg viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                
                                                <rect x="18" y="20" width="60" height="66" rx="4" fill="var(--surface-subtle)" stroke="var(--ink-soft)" stroke-width="2.5"></rect>
                                                <rect x="18" y="20" width="12" height="66" rx="2" fill="var(--public-link)"></rect>
                                                <circle cx="24" cy="32" r="2.5" fill="var(--gold-soft)"></circle>
                                                <circle cx="24" cy="50" r="2.5" fill="var(--gold-soft)"></circle>
                                                <circle cx="24" cy="68" r="2.5" fill="var(--gold-soft)"></circle>
                                                
                                                <line x1="36" y1="32" x2="70" y2="32" stroke="var(--ink-faint)" stroke-width="2.5" stroke-linecap="round"></line>
                                                <line x1="36" y1="42" x2="66" y2="42" stroke="var(--ink-faint)" stroke-width="2" stroke-linecap="round"></line>
                                                <line x1="36" y1="52" x2="70" y2="52" stroke="var(--ink-faint)" stroke-width="2" stroke-linecap="round"></line>
                                                <line x1="36" y1="62" x2="60" y2="62" stroke="var(--ink-faint)" stroke-width="2" stroke-linecap="round"></line>
                                                
                                                <g transform="translate(60, 48) rotate(40)">
                                                    <rect x="0" y="0" width="8" height="32" rx="1.5" fill="var(--gold)" stroke="var(--gold)" stroke-width="1"></rect>
                                                    <path d="M0 32L4 38L8 32H0Z" fill="var(--public-ink)"></path>
                                                </g>
                                            </svg>
                                        </div>
                                    </div>
                                    <div class="sop-content-wrap">
                                        <div class="font-weight-bold mb-1" style="color: var(--public-link); font-size: .875rem;">Pencatatan Permohonan di Buku Register</div>
                                        <div>Setelah dokumen dinyatakan lengkap dan valid, petugas TU mencatat permohonan legalisir ke dalam <strong>Buku Register Pelayanan Legalisir Ijazah</strong> untuk penomoran dan arsip dokumentasi resmi.</div>
                                    </div>
                                </div>

                                
                                <div class="sop-step-row">
                                    <div class="d-flex align-items-center sop-step-row-top">
                                        <div class="sop-pill-num">05</div>
                                        <div class="sop-icon-wrap">
                                            
                                            <svg viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                
                                                <rect x="18" y="16" width="54" height="68" rx="4" fill="var(--public-on-deep)" stroke="var(--public-primary)" stroke-width="2"></rect>
                                                <line x1="26" y1="26" x2="60" y2="26" stroke="var(--ink-faint)" stroke-width="2" stroke-linecap="round"></line>
                                                <line x1="26" y1="34" x2="56" y2="34" stroke="var(--ink-faint)" stroke-width="2" stroke-linecap="round"></line>
                                                
                                                <path d="M26 56C30 52 32 60 36 54C40 50 42 58 48 54" stroke="var(--public-link)" stroke-width="2.5" stroke-linecap="round"></path>
                                                
                                                <g transform="translate(48, 42)">
                                                    
                                                    <ellipse cx="22" cy="10" rx="10" ry="6" fill="var(--gold)"></ellipse>
                                                    <path d="M16 10V24H28V10H16Z" fill="var(--gold)"></path>
                                                    
                                                    <rect x="6" y="24" width="32" height="12" rx="3" fill="var(--public-ink)"></rect>
                                                    
                                                    <ellipse cx="22" cy="42" rx="16" ry="6" fill="var(--blue)" opacity="0.85"></ellipse>
                                                    <ellipse cx="22" cy="42" rx="12" ry="4" stroke="var(--public-on-deep)" stroke-width="1"></ellipse>
                                                </g>
                                            </svg>
                                        </div>
                                    </div>
                                    <div class="sop-content-wrap">
                                        <div class="font-weight-bold mb-1" style="color: var(--public-link); font-size: .875rem;">Proses Legalisir Resmi</div>
                                        <div>Dokumen salinan fotokopi ijazah dibubuhi <strong>cap/stempel resmi basah {{ displaySchoolName }}</strong> dan ditandatangani oleh <strong>Kepala Madrasah/Sekolah</strong> atau pejabat yang berwenang.</div>
                                    </div>
                                    <div class="sop-estimasi-box">
                                        <div class="sop-estimasi-head">
                                            <i class="fa-regular fa-calendar-check mr-1" aria-hidden="true"></i> Estimasi Waktu
                                            <span class="sop-days">1 HARI</span>
                                        </div>
                                        <div class="sop-estimasi-foot">Maksimal / Hari Kerja</div>
                                    </div>
                                </div>

                                
                                <div class="sop-step-row">
                                    <div class="d-flex align-items-center sop-step-row-top">
                                        <div class="sop-pill-num">06</div>
                                        <div class="sop-icon-wrap">
                                            
                                            <svg viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                                                
                                                <rect x="18" y="22" width="46" height="58" rx="3" fill="var(--public-primary)" stroke="var(--public-link)" stroke-width="2"></rect>
                                                <rect x="22" y="26" width="8" height="50" fill="var(--public-link)"></rect>
                                                <rect x="34" y="34" width="22" height="14" rx="2" fill="var(--gold-soft)"></rect>
                                                <line x1="38" y1="39" x2="52" y2="39" stroke="var(--public-primary)" stroke-width="1.5"></line>
                                                
                                                <rect x="42" y="16" width="44" height="60" rx="3" fill="var(--public-on-deep)" stroke="var(--green)" stroke-width="2"></rect>
                                                <path d="M42 20L64 36L86 20" stroke="var(--green)" stroke-width="2"></path>
                                                
                                                <circle cx="64" cy="46" r="9" fill="var(--green)"></circle>
                                                <path d="M60 46L63 49L69 43" stroke="var(--public-on-deep)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
                                            </svg>
                                        </div>
                                    </div>
                                    <div class="sop-content-wrap">
                                        <div class="font-weight-bold mb-1" style="color: var(--green); font-size: .875rem;">Pengambilan Hasil Legalisir Sah</div>
                                        <div>Pemohon atau perwakilan mengambil kembali <strong>Ijazah Asli</strong> beserta dokumen fotokopi yang telah selesai dilegalisir secara sah sesuai dengan jumlah permohonan yang diserahkan.</div>
                                    </div>
                                </div>

                                
                                <div class="sop-info-bar mb-0">
                                    <i class="fa-solid fa-shield-halved fa-2x mr-3 text-success" aria-hidden="true"></i>
                                    <div>
                                        <strong>PELAYANAN BEBAS BIAYA (GRATIS):</strong>
                                        <span class="d-block" style="font-size: .75rem; opacity: 0.9;">Seluruh proses pengesahan &amp; legalisir ijazah di {{ displaySchoolName }} adalah <strong>Rp 0,- (Bebas Pungli)</strong>.</span>
                                    </div>
                                </div>
                            </div>
                        </div>
</section>
</template>
