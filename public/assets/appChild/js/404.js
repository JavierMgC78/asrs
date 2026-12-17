document.addEventListener('DOMContentLoaded', () => {
    const link = document.querySelector('.not-found-link');
    if (link) {
        link.dataset.routeStatus = '404';
    }
});