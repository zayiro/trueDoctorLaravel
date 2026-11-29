{{-- Estilos extra de la ficha de clínica (prefijo pf-). Se suman a public.profile._styles. --}}
<style>
.pf-banner{background:#fffbeb;border:1px solid #fcd34d;color:#78350f;border-radius:12px;padding:12px 16px;font-size:.875rem;line-height:1.5;margin-bottom:16px}
.pf-filter{display:flex;flex-wrap:wrap;gap:6px;margin:0 0 14px}
.pf-filter button{cursor:pointer;font:inherit;font-size:12px;font-weight:600;line-height:1.5;padding:4px 12px;border-radius:999px;background:#fff;border:1px solid #cbd5e1;color:#334155}
.pf-filter button[aria-pressed="true"]{background:#1e3a8a;border-color:#1e3a8a;color:#fff}
.pf-team{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:12px}
.pf-doc{border:1px solid #e2e8f0;border-radius:14px;padding:14px;display:flex;flex-direction:column;gap:10px}
.pf-doc__top{display:flex;gap:12px;align-items:center}
.pf-doc__img{width:56px;height:56px;border-radius:14px;object-fit:cover;background:#f1f5f9;flex:none;display:block}
.pf-doc__img--ph{display:flex;align-items:center;justify-content:center;font-size:1.4rem;font-weight:800;color:#94a3b8}
.pf-doc__name{font-weight:700;margin:0;color:#0f172a;font-size:.95rem;line-height:1.25}
.pf-doc__name a{color:inherit;text-decoration:none}
.pf-doc__name a:hover{text-decoration:underline}
.pf-doc__spec{margin:2px 0 0;color:#475569;font-size:.8rem;line-height:1.35}
.pf-doc .pf-next{margin:0;padding:6px 10px;font-size:.8rem}
.pf-doc__act{display:flex;gap:8px;margin-top:auto;flex-wrap:wrap}
.pf-doc__rate{display:inline-flex;align-items:center;gap:4px;font-size:.8rem;color:#475569}
.pf-rev{padding:12px 0;border-top:1px solid #f1f5f9}
.pf-rev:first-of-type{border-top:0;padding-top:0}
.pf-rev__h{display:flex;align-items:center;gap:8px;flex-wrap:wrap;font-size:.85rem;color:#475569}
.pf-rev__h strong{color:#0f172a}
.pf-rev p{margin:6px 0 0;color:#334155;font-size:.9rem;line-height:1.55;white-space:pre-line}
.pf-modal{position:fixed;inset:0;z-index:60;background:rgba(15,23,42,.5);display:flex;align-items:center;justify-content:center;padding:16px}
.pf-modal__box{background:#fff;border-radius:16px;padding:20px;width:100%;max-width:440px}
.pf-ta{width:100%;border:1px solid #cbd5e1;border-radius:12px;padding:10px 12px;font:inherit;font-size:.9rem;min-height:110px;resize:vertical;color:#0f172a}
.pf-btn--b{background:#fff;color:#0f172a;border-color:#fff}
.pf-sum{display:flex;align-items:center;gap:8px;margin:0 0 12px;font-size:.9rem;color:#475569}
.pf-sum strong{color:#0f172a}
.pf-dist{margin:0 0 16px}
.pf-dist>div{display:flex;align-items:center;gap:8px;font-size:.78rem;color:#475569;margin:4px 0}
.pf-dist>div>span:first-child{width:12px;text-align:right}
.pf-dist>div>span:last-child{width:24px;text-align:right}
.pf-dist i{flex:1;height:6px;border-radius:999px;background:#f1f5f9;overflow:hidden;display:block}
.pf-dist i b{display:block;height:100%;background:#f59e0b;border-radius:999px}
.pf-msg{border-radius:12px;padding:10px 14px;font-size:.875rem;margin:0 0 14px;line-height:1.45}
.pf-msg--ok{background:#ecfdf5;border:1px solid #a7f3d0;color:#065f46}
.pf-msg--err{background:#fff1f2;border:1px solid #fecdd3;color:#9f1239}
.pf-msg--info{background:#f8fafc;border:1px solid #e2e8f0;color:#475569}
.pf-form{background:#f8fafc;border:1px solid #e2e8f0;border-radius:14px;padding:16px;margin:0 0 16px}
.pf-form label{display:block;font-size:.8rem;font-weight:700;color:#334155;margin:12px 0 6px}
.pf-sbtn{background:none;border:0;padding:2px;cursor:pointer;border-radius:6px;line-height:0}
.pf-sbtn svg{width:30px;height:30px;fill:#cbd5e1;display:block}
.pf-sbtn.is-on svg{fill:#f59e0b}
.pf-sbtn:focus-visible,.pf-gal button:focus-visible,.pf-lb__b:focus-visible{outline:2px solid #2563eb;outline-offset:2px}
.pf-btn[disabled]{opacity:.5;cursor:not-allowed}
.pf-count{text-align:right;color:#64748b;font-size:.75rem;margin:2px 0 0}
.pf-rev__av{width:36px;height:36px;border-radius:50%;background:#e0f2fe;color:#075985;display:flex;align-items:center;justify-content:center;font-weight:800;flex:none;text-transform:uppercase}
.pf-rev__top{display:flex;align-items:center;justify-content:space-between;gap:12px}
.pf-rev__who{display:flex;align-items:center;gap:10px}
.pf-rev__who p{margin:0;font-size:.9rem;color:#0f172a;font-weight:700;line-height:1.25}
.pf-rev__who small{display:block;font-weight:400;color:#64748b;font-size:.75rem}
.pf-gal{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px}
.pf-gal button{position:relative;padding:0;border:0;border-radius:12px;overflow:hidden;cursor:pointer;aspect-ratio:4/3;background:#f1f5f9;display:block;width:100%}
.pf-gal img{width:100%;height:100%;object-fit:cover;display:block}
.pf-gal__more{position:absolute;inset:0;background:rgba(15,23,42,.65);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:.9rem}
.pf-lb{position:fixed;inset:0;z-index:70;background:rgba(2,6,23,.92);display:flex;align-items:center;justify-content:center;padding:16px}
.pf-lb img{max-width:100%;max-height:80vh;border-radius:12px;object-fit:contain;display:block}
.pf-lb__b{position:absolute;background:rgba(255,255,255,.16);color:#fff;border:0;border-radius:12px;min-width:44px;min-height:44px;font-size:1.5rem;line-height:1;cursor:pointer}
.pf-lb__x{top:12px;right:12px}
.pf-lb__p{left:12px;top:50%;transform:translateY(-50%)}
.pf-lb__nx{right:12px;top:50%;transform:translateY(-50%)}
.pf-lb__n{position:absolute;bottom:14px;left:50%;transform:translateX(-50%);margin:0;background:rgba(255,255,255,.16);color:#fff;border-radius:999px;padding:4px 14px;font-size:.8rem}
@media (min-width:640px){.pf-gal{grid-template-columns:repeat(3,minmax(0,1fr))}}
</style>
