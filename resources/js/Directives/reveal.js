// v-reveal: fades an element up once, the first time it scrolls into view.
// Usage: <div v-reveal> or <div v-reveal="150"> (delay in ms).
//
// It only runs in the browser (a directive's mounted hook never runs during SSR),
// so server-rendered HTML is always fully visible. Elements already on screen when
// the page loads, and visitors who prefer reduced motion, are left untouched.
export const vReveal = {
    mounted(el, binding) {
        if (!('IntersectionObserver' in window)) return;
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

        const rect = el.getBoundingClientRect();
        if (rect.top < window.innerHeight) return;

        el.style.opacity = '0';
        el.style.transform = 'translateY(24px)';
        el.style.transition = `opacity 700ms ease-out ${binding.value || 0}ms, transform 700ms ease-out ${binding.value || 0}ms`;

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    el.style.opacity = '';
                    el.style.transform = '';
                    observer.disconnect();
                }
            });
        }, { threshold: 0.15 });
        observer.observe(el);
        el._revealObserver = observer;
    },
    unmounted(el) {
        el._revealObserver?.disconnect();
    },
};
