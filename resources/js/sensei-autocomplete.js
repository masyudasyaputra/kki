export default function senseiAutocomplete(users, selected = '') {
    return {
        users, selected: String(selected ?? ''), search: '', open: false, active: -1,
        init() {
            this.search = this.users.find(user => String(user.id) === this.selected)?.name ?? '';
            this.$nextTick(() => this.notify());
        },
        notify() { this.$dispatch('sensei-selected', { id: this.selected, name: this.search }); },
        get matches() {
            const term = this.search.trim().toLocaleLowerCase('id');
            return term ? this.users.filter(user => `${user.name} ${user.email ?? ''}`.toLocaleLowerCase('id').includes(term)).slice(0, 20) : [];
        },
        edit() { this.selected = ''; this.active = -1; this.open = !!this.search.trim(); this.notify(); },
        choose(user) { this.selected = String(user.id); this.search = user.name; this.open = false; this.active = -1; this.notify(); },
        clear() { this.selected = ''; this.search = ''; this.open = false; this.active = -1; this.notify(); },
        move(step) {
            if (!this.matches.length) return;
            this.open = true;
            this.active = (this.active + step + this.matches.length) % this.matches.length;
            this.$nextTick(() => this.$refs.options?.querySelector(`[data-option-index="${this.active}"]`)?.scrollIntoView({ block: 'nearest' }));
        },
        confirm(event) {
            if (!this.open) return;
            event.preventDefault();
            if (this.active >= 0 && this.matches[this.active]) this.choose(this.matches[this.active]);
        },
    };
}
