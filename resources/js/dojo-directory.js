export default function dojoDirectory() {
    let cards = [];
    let matches = [];
    return {
        query: '', region: '', page: 1, pageSize: 4, total: 0, pages: 1,
        init() {
            this.pageSize = window.matchMedia('(max-width: 640px)').matches ? 2 : 4;
            cards = [...(this.$refs.results?.querySelectorAll('[data-dojo]') ?? [])];
            this.applyFilters();
        },
        applyFilters() {
            const term = this.query.trim().toLocaleLowerCase('id');
            matches = cards.filter(card => (!this.region || card.dataset.region === this.region)
                && (!term || card.dataset.search.includes(term)));
            this.total = matches.length;
            this.pages = Math.max(1, Math.ceil(this.total / this.pageSize));
            this.go(1);
        },
        go(page) {
            this.page = Math.max(1, Math.min(this.pages, page));
            const visible = new Set(matches.slice((this.page - 1) * this.pageSize, this.page * this.pageSize));
            cards.forEach(card => { card.hidden = !visible.has(card); });
        },
    };
}
