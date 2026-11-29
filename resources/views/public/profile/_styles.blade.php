{{-- Estilos propios de la ficha pública (prefijo pf-). No dependen de recompilar Tailwind. --}}
<style>
.pf-wrap{max-width:1120px;margin:0 auto;padding:16px 16px 96px;color:#0f172a}
.pf-wrap *,.pf-wrap *::before,.pf-wrap *::after{box-sizing:border-box}
.pf-card{background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:20px}
.pf-card+.pf-card,.pf-stack>*+*{margin-top:16px}
.pf-flush{padding:0}
.pf-h2{font-size:1.05rem;font-weight:700;line-height:1.3;margin:0 0 12px;color:#0f172a}
.pf-h3{font-size:.8rem;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:#475569;margin:16px 0 8px}
.pf-muted{color:#475569;font-size:.875rem;line-height:1.5}
.pf-note{color:#475569;font-size:.78rem;line-height:1.45;margin:0 0 12px}
.pf-hero{display:flex;gap:16px;align-items:flex-start}
.pf-avatar{width:96px;height:96px;border-radius:20px;object-fit:cover;background:#e2e8f0;flex:none;display:block}
.pf-avatar--ph{display:flex;align-items:center;justify-content:center;font-size:2.5rem;font-weight:800;color:#94a3b8;background:#f1f5f9}
.pf-hero__body{min-width:0;flex:1}
.pf-name{font-size:1.5rem;font-weight:800;line-height:1.2;margin:0;color:#0f172a}
.pf-spec{margin:4px 0 0;color:#334155;font-size:.95rem;font-weight:500}
.pf-rating{display:flex;align-items:center;gap:6px;margin:8px 0 0;font-size:.875rem;color:#475569}
.pf-rating a{color:inherit;text-decoration:underline}
.pf-star{width:16px;height:16px;fill:#f59e0b;flex:none}
.pf-chips{display:flex;flex-wrap:wrap;gap:6px;margin:12px 0 0}
.pf-chip{display:inline-flex;align-items:center;gap:6px;padding:3px 11px;border-radius:999px;background:#f1f5f9;border:1px solid #e2e8f0;color:#334155;font-size:12px;font-weight:600;line-height:1.5}
.pf-chip--sky{background:#f0f9ff;border-color:#bae6fd;color:#075985}
.pf-chip--ok{background:#ecfdf5;border-color:#a7f3d0;color:#065f46}
.pf-next{display:flex;align-items:center;gap:8px;margin:14px 0 0;padding:10px 12px;border-radius:12px;background:#f0fdf4;border:1px solid #bbf7d0;color:#14532d;font-size:.9rem}
.pf-next--none{background:#f8fafc;border-color:#e2e8f0;color:#475569}
.pf-dot{width:8px;height:8px;border-radius:50%;background:#16a34a;flex:none}
.pf-next--none .pf-dot{background:#94a3b8}
.pf-cta{display:flex;flex-wrap:wrap;gap:10px;margin:14px 0 0}
.pf-btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:12px 20px;border-radius:12px;background:#2563eb;color:#fff;font-weight:700;font-size:.95rem;text-decoration:none;border:1px solid #2563eb;line-height:1.2;min-height:44px}
.pf-btn:hover{background:#1d4ed8;border-color:#1d4ed8}
.pf-btn--o{background:#fff;color:#1e40af;border-color:#bfdbfe}
.pf-btn--o:hover{background:#eff6ff;border-color:#93c5fd}
.pf-btn--sm{padding:8px 14px;font-size:.85rem;min-height:38px;border-radius:10px}
.pf-grid{display:grid;grid-template-columns:minmax(0,1fr);gap:16px;margin-top:16px}
.pf-aside-book{display:none}
.pf-facts{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin:0;padding:0;list-style:none}
.pf-facts dt{font-size:.72rem;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:#475569;margin:0}
.pf-facts dd{margin:2px 0 0;font-weight:600;color:#0f172a;font-size:.95rem}
.pf-bio{white-space:pre-line;line-height:1.65;color:#334155;font-size:.95rem;margin:0}
.pf-more>summary{cursor:pointer;color:#0369a1;font-weight:600;font-size:.9rem;margin-top:8px}
.pf-svc{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:12px 0;border-top:1px solid #f1f5f9}
.pf-svc:first-of-type{border-top:0;padding-top:0}
.pf-svc__name{font-weight:600;color:#0f172a;margin:0}
.pf-svc__meta{color:#475569;font-size:.8rem;margin:2px 0 0}
.pf-svc__price{font-weight:800;color:#0f172a;white-space:nowrap}
.pf-svc__act{display:flex;align-items:center;gap:12px;flex:none}
.pf-loc{padding:14px;border:1px solid #e2e8f0;border-radius:12px}
.pf-loc+.pf-loc{margin-top:12px}
.pf-loc__t{display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin:0;font-weight:700;color:#0f172a}
.pf-loc p{margin:6px 0 0;color:#475569;font-size:.875rem;line-height:1.5}
.pf-sch{list-style:none;margin:8px 0 0;padding:0;font-size:.875rem;color:#334155}
.pf-sch li{display:flex;gap:10px}
.pf-sch b{min-width:96px;font-weight:600}
.pf-list{margin:0;padding:0;list-style:none}
.pf-list li{padding:8px 0;border-top:1px solid #f1f5f9;color:#334155;font-size:.9rem}
.pf-list li:first-child{border-top:0}
.pf-list small{display:block;color:#475569;font-size:.8rem}
.pf-tags{display:flex;flex-wrap:wrap;gap:6px;margin:0;padding:0;list-style:none}
.pf-links a{color:#0369a1;font-weight:600;text-decoration:underline}
.pf-links{display:flex;flex-wrap:wrap;gap:6px 14px;margin:0;padding:0;list-style:none;font-size:.9rem}
.pf-faq{border-top:1px solid #f1f5f9}
.pf-faq:first-of-type{border-top:0}
.pf-faq>summary{cursor:pointer;padding:12px 0;font-weight:600;color:#0f172a;font-size:.95rem;list-style-position:inside}
.pf-faq>p{margin:0 0 12px;color:#334155;font-size:.9rem;line-height:1.6}
.pf-trust{margin:0;padding:0;list-style:none}
.pf-trust li{display:flex;gap:10px;padding:8px 0;color:#334155;font-size:.875rem;line-height:1.45}
.pf-trust svg{width:18px;height:18px;flex:none;color:#047857;margin-top:1px}
.pf-price{font-size:1.6rem;font-weight:800;color:#0f172a;margin:0;line-height:1.2}
.pf-price small{display:block;font-size:.75rem;font-weight:600;color:#475569}
.pf-bookbar{position:fixed;left:0;right:0;bottom:0;z-index:40;display:flex;align-items:center;justify-content:space-between;gap:12px;background:#fff;border-top:1px solid #e2e8f0;padding:10px 16px;box-shadow:0 -4px 14px rgba(15,23,42,.08)}
.pf-bookbar__p{display:flex;flex-direction:column;line-height:1.2;color:#475569;font-size:.75rem}
.pf-bookbar__p strong{font-size:1.1rem;color:#0f172a}
.pf-recruit{background:#0f172a;border-color:#0f172a;color:#e2e8f0}
.pf-recruit .pf-h2{color:#fff}
.pf-recruit p{color:#cbd5e1;font-size:.9rem;line-height:1.55;margin:0 0 12px}
.pf-scroll{overflow-x:auto;background:#fff;border-radius:12px;margin:12px 0}
.pf-cmp{width:100%;border-collapse:collapse;color:#0f172a;font-size:.875rem;min-width:420px}
.pf-cmp th,.pf-cmp td{padding:10px 12px;text-align:left;border-bottom:1px solid #e2e8f0}
.pf-cmp thead th{background:#f1f5f9;font-weight:700}
.pf-cmp tbody th{font-weight:600;color:#334155}
.pf-cmp tr:last-child th,.pf-cmp tr:last-child td{border-bottom:0}
.pf-btn--w{background:#fff;color:#0f172a;border-color:#fff}
.pf-btn--w:hover{background:#e2e8f0;border-color:#e2e8f0}
.pf-anchor{scroll-margin-top:16px}
@media (min-width:900px){
 .pf-wrap{padding-bottom:32px}
 .pf-grid{grid-template-columns:minmax(0,1fr) 340px;align-items:start}
 .pf-aside{position:sticky;top:16px}
 .pf-aside-book{display:block}
 .pf-bookbar{display:none}
 .pf-avatar{width:120px;height:120px}
 .pf-name{font-size:1.75rem}
}
@media (max-width:480px){
 .pf-hero{flex-direction:column}
 .pf-svc{flex-direction:column;align-items:flex-start}
 .pf-svc__act{width:100%;justify-content:space-between}
 .pf-sch li{flex-direction:column;gap:0}
}
</style>
