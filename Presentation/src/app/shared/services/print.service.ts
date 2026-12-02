import { Service } from '@angular/core';
import jsPDF from 'jspdf';
import { autoTable, CellInput } from 'jspdf-autotable';
import { BarraGrafico } from '../models/reporte-model';

export interface GraficoReporte {
    titulo: string;
    barras: BarraGrafico[];
    formato?: (valor: number) => string;
}

const COLORES: [number, number, number][] = [
    [37, 99, 235], [5, 150, 105], [217, 119, 6], [220, 38, 38], [124, 58, 237], [8, 145, 178],
];

@Service()
export class PrintService {
    print(columnHeaders: string[], rows: CellInput[][], title: string, save = false, grafico?: GraficoReporte, subtitulo?: string): void {
        const doc = new jsPDF({
            orientation: 'portrait',  //landscape
            unit: 'px',
            format: 'letter'});

        const ancho = doc.internal.pageSize.width;
        doc.setFontSize(16);
        doc.text(title, (ancho / 2), 25, {align: 'center'} );
        doc.setFontSize(9);
        doc.setTextColor(90);
        doc.text(subtitulo ?? `Generado: ${new Date().toLocaleString('es-CR')}`, ancho / 2, 37, {align: 'center'});
        doc.setTextColor(0);

        let inicioTabla = 50;
        if (grafico && grafico.barras.length > 0) {
            inicioTabla = this.dibujarGrafico(doc, grafico, 50) + 15;
        }

        autoTable(doc, {
            startY: inicioTabla,
            head: [columnHeaders],
            body: rows
        });
        if (save) {
            const timestamp = new Date().toISOString().replace(/[:.]/g, '-');
            doc.save(`reporte-${timestamp}.pdf`);
        } else {
            doc.output("dataurlnewwindow");
        }
    }

    private dibujarGrafico(doc: jsPDF, grafico: GraficoReporte, y: number): number {
        const ancho = doc.internal.pageSize.width;
        const margen = 40;
        const altoArea = 170;
        const anchoArea = ancho - margen * 2;
        const maximo = Math.max(...grafico.barras.map((b) => b.valor), 1);
        const formato = grafico.formato ?? ((v: number) => v.toString());

        doc.setFontSize(11);
        doc.text(grafico.titulo, ancho / 2, y, {align: 'center'});

        const base = y + 15 + altoArea;
        doc.setDrawColor(150);
        doc.line(margen, y + 15, margen, base);
        doc.line(margen, base, margen + anchoArea, base);

        const espacio = anchoArea / grafico.barras.length;
        const anchoBarra = Math.min(espacio * 0.6, 60);

        doc.setFontSize(8);
        grafico.barras.forEach((barra, i) => {
            const alto = (barra.valor / maximo) * (altoArea - 15);
            const x = margen + espacio * i + (espacio - anchoBarra) / 2;
            const [r, g, b] = COLORES[i % COLORES.length];
            doc.setFillColor(r, g, b);
            doc.rect(x, base - alto, anchoBarra, alto, 'F');
            doc.text(formato(barra.valor), x + anchoBarra / 2, base - alto - 3, {align: 'center'});
            const etiqueta = barra.etiqueta.length > 18 ? barra.etiqueta.slice(0, 17) + '…' : barra.etiqueta;
            doc.text(etiqueta, x + anchoBarra / 2, base + 10, {align: 'center'});
        });

        return base + 15;
    }
}
