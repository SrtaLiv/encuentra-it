// fire-and-forget: tells the server how many questions were answered so the admin
// can see where people drop off. failures are ignored, they never block the quiz.
export function trackQuizProgress(answered: number) {
    const token = document.cookie
        .split('; ')
        .find((cookie) => cookie.startsWith('XSRF-TOKEN='))
        ?.split('=')[1];

    if (!token) {
        return;
    }

    fetch('/test/progreso', {
        method: 'POST',
        keepalive: true,
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-XSRF-TOKEN': decodeURIComponent(token),
        },
        body: JSON.stringify({ answered }),
    }).catch(() => undefined);
}
