export function autosize(node: HTMLTextAreaElement, _value?: string) {
    function resize() {
        node.style.height = 'auto';
        if (node.scrollHeight > 0) {
            node.style.height = `${node.scrollHeight}px`;
        }
    }

    resize();

    node.addEventListener('input', resize);

    const observer = typeof ResizeObserver !== 'undefined' ? new ResizeObserver(resize) : null;
    observer?.observe(node);

    return {
        update() {
            resize();
        },
        destroy() {
            node.removeEventListener('input', resize);
            observer?.disconnect();
        },
    };
}
