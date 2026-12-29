const indonesianDateFormatter = new Intl.DateTimeFormat('id-ID', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    year: 'numeric',
    timeZone: 'UTC',
});

const jakartaDateFormatter = new Intl.DateTimeFormat('en-US', {
    timeZone: 'Asia/Jakarta',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
});

const jakartaDateTimeFormatter = new Intl.DateTimeFormat('id-ID', {
    dateStyle: 'long',
    timeStyle: 'short',
    timeZone: 'Asia/Jakarta',
});

export function formatIndonesianDate(value: string): string {
    return indonesianDateFormatter.format(new Date(`${value.slice(0, 10)}T00:00:00Z`));
}

export function formatIndonesianDateTime(value: string): string {
    return jakartaDateTimeFormatter.format(new Date(value));
}

export function getTodayInJakarta(): string {
    const parts = jakartaDateFormatter.formatToParts(new Date());
    const getPart = (type: Intl.DateTimeFormatPartTypes): string => {
        const value = parts.find((part) => part.type === type)?.value;

        if (!value) {
            throw new Error(`Missing ${type} while formatting the Jakarta date.`);
        }

        return value;
    };

    return `${getPart('year')}-${getPart('month')}-${getPart('day')}`;
}
