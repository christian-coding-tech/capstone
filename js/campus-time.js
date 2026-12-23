(() => {
    const timeZone = 'Asia/Manila';
    const dateFormatter = new Intl.DateTimeFormat('en-PH', {
        timeZone,
        year: 'numeric',
        month: '2-digit',
        day: '2-digit'
    });

    function parse(value) {
        if (value instanceof Date) return value;
        const text = String(value ?? '').trim();
        if (!text) return null;

        const normalized = text.replace(' ', 'T');
        const hasTimeZone = /(?:Z|[+-]\d{2}:?\d{2})$/i.test(normalized);
        const dateTime = /^\d{4}-\d{2}-\d{2}$/.test(normalized)
            ? `${normalized}T00:00:00+08:00`
            : hasTimeZone ? normalized : `${normalized}+08:00`;
        const date = new Date(dateTime);
        return Number.isNaN(date.getTime()) ? null : date;
    }

    function formatDate(value, options = {}) {
        const date = parse(value);
        return date
            ? new Intl.DateTimeFormat('en-PH', { timeZone, ...options }).format(date)
            : '—';
    }

    function formatDateTime(value, options = {}) {
        return formatDate(value, {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: 'numeric',
            minute: '2-digit',
            ...options
        });
    }

    function todayParts() {
        const parts = Object.fromEntries(
            dateFormatter.formatToParts(new Date())
                .filter(part => part.type !== 'literal')
                .map(part => [part.type, Number(part.value)])
        );
        return { year: parts.year, month: parts.month, day: parts.day };
    }

    function today() {
        const { year, month, day } = todayParts();
        return `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
    }

    function calendarDate(year, monthIndex, day = 1) {
        return new Date(Date.UTC(year, monthIndex, day));
    }

    window.CampusTime = Object.freeze({
        timeZone,
        parse,
        formatDate,
        formatDateTime,
        today,
        todayParts,
        calendarDate
    });
})();