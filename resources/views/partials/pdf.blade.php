@push('scripts')
    {{-- html2canvas-pro understands the oklch() tokens emitted by Tailwind v4. --}}
    <script src="{{ asset('js/vendor/html2canvas-pro.min.js') }}"></script>
    <script src="{{ asset('js/vendor/jspdf.umd.min.js') }}"></script>
    <script>
        window.downloadPdf = function (elementId, filename) {
            const element = document.getElementById(elementId);

            if (!element || typeof html2canvas === 'undefined' || !window.jspdf || !window.jspdf.jsPDF) {
                window.print();
                return;
            }

            // Force light tokens while capturing; PDFs must never be dark.
            element.classList.add('theme-light');
            const restoreTheme = () => element.classList.remove('theme-light');

            html2canvas(element, {
                scale: 2,
                useCORS: true,
                backgroundColor: '#ffffff',
                logging: false,
            }).then((canvas) => {
                const pdf = new window.jspdf.jsPDF({ unit: 'mm', format: 'a4', orientation: 'portrait' });
                const pageWidth = pdf.internal.pageSize.getWidth();
                const pageHeight = pdf.internal.pageSize.getHeight();
                const margin = 8;
                const usableHeight = pageHeight - margin * 2;
                const imageWidth = pageWidth - margin * 2;
                const imageHeight = (canvas.height * imageWidth) / canvas.width;
                const imageData = canvas.toDataURL('image/jpeg', 0.95);

                let remaining = imageHeight;
                let position = margin;

                pdf.addImage(imageData, 'JPEG', margin, position, imageWidth, imageHeight);
                remaining -= usableHeight;

                while (remaining > 0) {
                    position = margin - (imageHeight - remaining);
                    pdf.addPage();
                    pdf.addImage(imageData, 'JPEG', margin, position, imageWidth, imageHeight);
                    remaining -= usableHeight;
                }

                pdf.save(filename);
            }).catch(() => {
                window.print();
            }).finally(restoreTheme);
        };
    </script>
@endpush
