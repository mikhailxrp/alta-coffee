export async function saveContentChanges(url, csrfToken, changes) {
    const formData = new FormData();
    formData.append('csrf_token', csrfToken);

    for (const [key, value] of Object.entries(changes)) {
        formData.append(`blocks[${key}]`, value);
    }

    const response = await fetch(url, {
        method: 'POST',
        body: formData,
        headers: {
            Accept: 'application/json',
        },
        credentials: 'same-origin',
    });

    let payload = null;
    try {
        payload = await response.json();
    } catch {
        payload = null;
    }

    return {
        status: response.status,
        ok: response.ok,
        payload,
    };
}
