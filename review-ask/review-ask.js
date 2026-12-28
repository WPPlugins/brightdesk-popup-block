// Review ask: after the fifth success, show one WordPress.org review link per plugin version.
// Runs only in this plugin's own admin screen. No network requests, no tracking; the count and the
// "already asked" flag stay in this browser's localStorage.
const words = {
    en: ['Rate this tool', 'Close'],
    de: ['Dieses Tool bewerten', 'Schließen'],
    es: ['Valorar esta herramienta', 'Cerrar'],
    fr: ['Évaluer cet outil', 'Fermer'],
    ja: ['このツールを評価', '閉じる'],
    pt: ['Avaliar esta ferramenta', 'Fechar']
};
const reviewAfter = 5;

const marker = document.querySelector('[data-bd-funnel-app]');
if (marker) {
    const { bdFunnelApp, bdLocale = 'en', bdRating = '', bdUser, bdSuccess, bdAssessment } = marker.dataset;
    const version = marker.dataset.bdVersion || '1.0.0';
    const namespace = 'brightdesk:' + bdFunnelApp + ':' + bdUser + ':';
    const [label, close] = words[bdLocale.slice(0, 2).toLowerCase()] || words.en;

    try {
        const get = (key) => JSON.parse(localStorage.getItem(namespace + key));
        const set = (key, value) => localStorage.setItem(namespace + key, JSON.stringify(value));
        let successes = Number(get('successes')) || 0;

        if (bdAssessment) {
            const [post, score] = bdAssessment.split(':').map(Number);
            const previous = get('post:' + post);
            set('post:' + post, score);
            if (previous !== null && score > previous) {
                successes += 1;
            }
        } else if (bdSuccess) {
            const count = Number(bdSuccess) || 0;
            const recorded = Number(get('count')) || 0;
            successes += Math.max(0, Math.min(count - recorded, 5));
            set('count', Math.max(count, recorded));
        }
        set('successes', successes);

        const asked = get('reviewVersions') || [];
        if (successes >= reviewAfter && bdRating.startsWith('https://wordpress.org/') && !asked.includes(version)) {
            set('reviewVersions', [...asked, version]);
            const notice = document.createElement('div');
            notice.className = 'notice notice-info inline';
            const line = document.createElement('p');
            const link = document.createElement('a');
            link.href = bdRating;
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.textContent = label;
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'button-link';
            button.textContent = close;
            button.style.marginInlineStart = '12px';
            button.addEventListener('click', () => notice.remove());
            link.addEventListener('click', () => notice.remove());
            line.append(link, button);
            notice.append(line);
            marker.append(notice);
        }
    } catch {
        // Without browser storage the plugin works the same; it just never asks for a review.
    }
}
