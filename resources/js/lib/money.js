const brazilianAmount = /^(\d{1,3}(?:\.\d{3})*|\d+)(?:,(\d{1,2}))?$/;

export function parseBrazilianMoney(value) {
    let input = String(value ?? '').trim();

    if (!input) {
        return { cents: null, error: 'Informe um valor.' };
    }

    input = input.replace(/^R\$\s*/i, '').trim();

    if (input.startsWith('-')) {
        return { cents: null, error: 'Informe um valor positivo.' };
    }

    if (/,\d{3}$/.test(input)) {
        return { cents: null, error: 'Use no máximo duas casas decimais.' };
    }

    const match = input.match(brazilianAmount);
    if (!match) {
        return { cents: null, error: 'Use um valor no formato brasileiro.' };
    }

    const whole = match[1].replaceAll('.', '');
    const fraction = (match[2] ?? '').padEnd(2, '0');
    const cents = Number(whole) * 100 + Number(fraction || 0);

    if (!Number.isSafeInteger(cents) || cents < 1) {
        return { cents: null, error: 'Informe um valor positivo.' };
    }

    return { cents, error: null };
}

export function centsToBrazilianInput(cents) {
    const amount = Math.max(0, Math.trunc(Number(cents) || 0));
    const whole = Math.floor(amount / 100);
    const fraction = String(amount % 100).padStart(2, '0');

    return `${whole},${fraction}`;
}

export function formatMoney(cents) {
    return new Intl.NumberFormat('pt-BR', {
        style: 'currency',
        currency: 'BRL',
    }).format((Number(cents) || 0) / 100);
}

export function formatDate(date) {
    const value = new Date(`${date}T12:00:00`);

    return new Intl.DateTimeFormat('pt-BR', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
    }).format(value).replace('.', '');
}
