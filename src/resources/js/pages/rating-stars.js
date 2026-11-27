const starPath = 'm12 2.5 2.9 5.9 6.5.9-4.7 4.6 1.1 6.5-5.8-3.1-5.8 3.1 1.1-6.5L2.6 9.3l6.5-.9Z';
export function ratingStars(value) {
        const group = document.createElement('span'); group.className = 'cp-rating-stars'; group.setAttribute('aria-label', `${value}/5 sao`);
        for (let i = 0; i < 5; i++) {
            const slot = document.createElement('span'); slot.className = 'cp-rating-star';
            slot.innerHTML = `<svg viewBox="0 0 24 24" aria-hidden="true"><path d="${starPath}"/></svg><svg viewBox="0 0 24 24" aria-hidden="true"><path d="${starPath}"/></svg>`;
            slot.lastElementChild.style.clipPath = `inset(0 ${100 - Math.max(0, Math.min(1, value - i)) * 100}% 0 0)`;
            group.append(slot);
        }
        return group;
    }
