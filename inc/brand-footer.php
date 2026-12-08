<style>
    .vcommerce-brand-footer {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 12px 24px;
        margin-top: 28px;
        padding: 16px 4px;
        border-top: 1px solid #e8edf3;
        color: #64748b;
        font-size: 13px;
        line-height: 1.5;
    }

    .vcommerce-brand-footer__name {
        color: #334155;
        font-weight: 600;
        letter-spacing: .01em;
    }

    .vcommerce-brand-footer__version {
        margin-left: 5px;
        color: #94a3b8;
        font-size: 11px;
        font-weight: 600;
        letter-spacing: .06em;
        text-transform: uppercase;
    }

    .vcommerce-brand-footer__credit a {
        color: #2563eb;
        font-weight: 600;
        text-decoration: none;
        transition: color .15s ease;
    }

    .vcommerce-brand-footer__credit a:hover,
    .vcommerce-brand-footer__credit a:focus-visible {
        color: #1d4ed8;
        text-decoration: underline;
        text-underline-offset: 3px;
    }

    @media (max-width: 575.98px) {
        .vcommerce-brand-footer {
            align-items: center;
            flex-direction: column;
            gap: 4px;
            padding: 14px 0;
        }
    }
</style>
<footer class="vcommerce-brand-footer" role="contentinfo">
    <span class="vcommerce-brand-footer__name">V-Commerce<span class="vcommerce-brand-footer__version">V2.0</span></span>
    <span class="vcommerce-brand-footer__credit">Powered by <a href="https://veenafrica.com" target="_blank" rel="noopener noreferrer">Veen Africa</a></span>
</footer>
