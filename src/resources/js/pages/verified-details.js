import {ratingStars} from './rating-stars.js';

export function renderDetailRating(place) {
    renderPlaceRating(document.getElementById('detail-rating'), place);
}

export function renderPlaceRating(target, place) {
    const summary = place.review_summary;
    const external = place.verified_details?.external_rating;
    const rating = summary?.count > 0 && Number.isFinite(summary.average)
        ? {score: summary.average, count: summary.count}
        : externalRatingLabel(place) !== '☆ Chưa có đánh giá' ? external : null;
    target.replaceChildren();
    if (!rating) { target.textContent = 'Chưa có đánh giá'; return; }
    const score = document.createElement('span'); score.textContent = rating.score.toLocaleString('vi-VN');
    target.append(score, ratingStars(rating.score));
    if (Number.isSafeInteger(rating.count) && rating.count >= 0) {
        const count = document.createElement('span'); count.textContent = `(${rating.count.toLocaleString('vi-VN')})`;
        count.setAttribute('aria-label', `${rating.count} đánh giá`); target.append(count);
    }
}

export function externalRatingLabel(place) {
    const rating = place.verified_details?.external_rating;
    if (!rating || !Number.isFinite(rating.score) || rating.score < 0 || rating.score > 5 || rating.scale !== 5 || typeof rating.source_name !== 'string') return '☆ Chưa có đánh giá';
    return rating.score.toLocaleString('vi-VN')+'/5 · '+rating.source_name;
}

export function placeRatingLabel(place) {
    const summary = place.review_summary;
    return summary?.count > 0 && Number.isFinite(summary.average) ? `${summary.average.toLocaleString('vi-VN')}/5 · ${summary.count} đánh giá StartMap` : externalRatingLabel(place);
}

export function renderVerifiedDetails(place) {
    renderDetailRating(place);
}
