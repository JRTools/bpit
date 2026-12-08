export function textToEditorHtml(text: string | null | undefined): string {
    if (!text) return '';

    return '<p>' + text.replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replace(/\r?\n/g, '<br>') + '</p>';
}
