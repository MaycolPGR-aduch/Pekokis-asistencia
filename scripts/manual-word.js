/*
 * Arma el manual de uso en Word con el mismo texto de la página /ayuda/
 * (contenido/ayuda.json). Así la web y el Word nunca dicen cosas distintas.
 *
 * Necesita la librería "docx" de npm (no va en el plugin). Por ejemplo:
 *   npm install --prefix %TEMP%\pka-word docx
 *   set NODE_PATH=%TEMP%\pka-word\node_modules
 *   node scripts/manual-word.js "C:\...\Manual-de-uso-Asistencia-Pekokis.docx"
 */
'use strict';

const fs = require( 'fs' );
const path = require( 'path' );
const {
	AlignmentType, Bookmark, BorderStyle, Document, Footer, HeadingLevel, ImageRun, InternalHyperlink,
	LevelFormat, Packer, PageBreak, PageNumber, Paragraph, PositionalTab, PositionalTabAlignment,
	PositionalTabRelativeTo, PositionalTabLeader, ShadingType, Table, TableCell, TableRow, TextRun, WidthType,
} = require( 'docx' );

const RAIZ = path.join( __dirname, '..' );
const SALIDA = process.argv[ 2 ] || 'Manual-de-uso-Asistencia-Pekokis.docx';
const c = JSON.parse( fs.readFileSync( path.join( RAIZ, 'contenido', 'ayuda.json' ), 'utf8' ) );
const logo = fs.readFileSync( path.join( RAIZ, 'assets', 'logo-pekokis.png' ) );

const LETRA = 'Arial';
const COLOR = { rosa: 'F048A5', rosaOscuro: 'C2287F', rosaSuave: 'FFEAF3', rosaBorde: 'F9CFE5', verde: '243B34', gris: '62716B', texto: '212322', linea: 'EFE3EA', info: '3B4CC0', infoSuave: 'E8EBFB', aviso: '9A5B00', avisoSuave: 'FFF1D6', avisoBorde: 'E3B057' };
const ANCHO = 11906 - 2 * 1300; // A4 menos los márgenes.

/** "Toca **Marcar entrada**." → texto normal y negritas (los trozos impares iban entre ** **). */
function partes( texto, extra = {} ) {
	return String( texto ).split( /\*\*(.+?)\*\*/ ).map( ( t, i ) => ( '' === t ? null : new TextRun( { text: t, bold: i % 2 === 1 || extra.bold ? true : undefined, color: extra.color, italics: extra.italics, font: LETRA } ) ) ).filter( Boolean );
}

const marca = ( id ) => 'm_' + id.replace( /[^a-z0-9]/gi, '_' ).slice( 0, 36 );

let instancia = 0;

function caja( texto, fondo, borde ) {
	return new Paragraph( {
		children: partes( texto ),
		shading: { type: ShadingType.CLEAR, color: 'auto', fill: fondo },
		border: { left: { style: BorderStyle.SINGLE, size: 24, color: borde, space: 8 } },
		indent: { left: 160, right: 160 },
		spacing: { before: 80, after: 160 },
	} );
}

function tabla( b ) {
	const n = b.columnas.length;
	const pesos = b.columnas.map( ( col, i ) => Math.max( 14, col.length, Math.min( 90, Math.max( ...b.filas.map( ( f ) => String( f[ i ] ).length ) ) ) ) );
	const suma = pesos.reduce( ( a, x ) => a + x, 0 );
	const anchos = pesos.map( ( p ) => Math.round( ( ANCHO * p ) / suma ) );
	anchos[ n - 1 ] = ANCHO - anchos.slice( 0, n - 1 ).reduce( ( a, x ) => a + x, 0 );
	const bordes = { top: { style: BorderStyle.SINGLE, size: 4, color: COLOR.rosaBorde }, bottom: { style: BorderStyle.SINGLE, size: 4, color: COLOR.rosaBorde }, left: { style: BorderStyle.SINGLE, size: 4, color: COLOR.rosaBorde }, right: { style: BorderStyle.SINGLE, size: 4, color: COLOR.rosaBorde } };
	const celda = ( texto, i, cabecera ) => new TableCell( {
		width: { size: anchos[ i ], type: WidthType.DXA },
		borders: bordes,
		margins: { top: 80, bottom: 80, left: 110, right: 110 },
		shading: cabecera ? { type: ShadingType.CLEAR, color: 'auto', fill: COLOR.rosaSuave } : undefined,
		children: [ new Paragraph( { spacing: { before: 0, after: 0 }, children: partes( texto, cabecera ? { bold: true, color: COLOR.verde } : ( 0 === i ? { bold: true } : {} ) ) } ) ],
	} );

	return new Table( {
		width: { size: ANCHO, type: WidthType.DXA },
		columnWidths: anchos,
		rows: [
			new TableRow( { tableHeader: true, cantSplit: true, children: b.columnas.map( ( col, i ) => celda( col, i, true ) ) } ),
			...b.filas.map( ( f ) => new TableRow( { cantSplit: true, children: f.map( ( t, i ) => celda( t, i, false ) ) } ) ),
		],
	} );
}

function bloque( b ) {
	switch ( b.tipo ) {
		case 'p':
			return [ new Paragraph( { children: partes( b.texto ) } ) ];
		case 'nota':
			return [ caja( b.texto, COLOR.infoSuave, COLOR.info ) ];
		case 'aviso':
			return [ caja( b.texto, COLOR.avisoSuave, COLOR.avisoBorde ) ];
		case 'pasos':
			instancia++;
			return b.items.map( ( t ) => new Paragraph( { children: partes( t ), numbering: { reference: 'pasos', level: 0, instance: instancia }, spacing: { after: 80 } } ) );
		case 'lista':
			return b.items.map( ( t ) => new Paragraph( { children: partes( t ), numbering: { reference: 'vinetas', level: 0 }, spacing: { after: 80 } } ) );
		case 'tabla':
			return [ tabla( b ), new Paragraph( { spacing: { after: 80 }, children: [] } ) ];
	}
	return [];
}

const titulo = ( texto, nivel, id, salto ) => new Paragraph( {
	heading: nivel,
	pageBreakBefore: !! salto,
	children: id ? [ new Bookmark( { id: marca( id ), children: [ new TextRun( { text: texto.replace( /\*\*/g, '' ) } ) ] } ) ] : [ new TextRun( { text: texto.replace( /\*\*/g, '' ) } ) ],
} );

const enlace = ( texto, id, sangria, negrita ) => new Paragraph( {
	indent: { left: sangria },
	spacing: { before: negrita ? 120 : 0, after: 30 },
	children: [ new InternalHyperlink( { anchor: marca( id ), children: [ new TextRun( { text: texto.replace( /\*\*/g, '' ), bold: negrita, color: negrita ? COLOR.rosaOscuro : COLOR.texto, font: LETRA } ) ] } ) ],
} );

// --- Portada
const hijos = [
	new Paragraph( { spacing: { before: 1800, after: 480 }, children: [ new ImageRun( { type: 'png', data: logo, transformation: { width: 232, height: 62 }, altText: { title: 'Pekokis', description: 'Logo de Pekokis', name: 'logo' } } ) ] } ),
	new Paragraph( { spacing: { after: 120 }, children: [ new TextRun( { text: 'MANUAL DE USO', bold: true, color: COLOR.rosaOscuro, size: 24, font: LETRA } ) ] } ),
	new Paragraph( { heading: HeadingLevel.TITLE, children: [ new TextRun( { text: c.titulo } ) ] } ),
	new Paragraph( { spacing: { after: 360 }, children: partes( c.intro, { color: COLOR.gris } ) } ),
	caja( 'También puedes leer esta ayuda en el celular, con buscador: **asistencia.pekokis.com/ayuda**', COLOR.rosaSuave, COLOR.rosa ),
	new Paragraph( { spacing: { before: 360 }, children: [ new TextRun( { text: 'Actualizado: ' + c.actualizado, color: COLOR.gris, font: LETRA } ) ] } ),
];

// --- Contenido (con enlaces a cada parte y sección)
hijos.push( new Paragraph( { heading: HeadingLevel.HEADING_1, pageBreakBefore: true, children: [ new TextRun( { text: 'Contenido' } ) ] } ) );
for ( const p of c.partes ) {
	hijos.push( enlace( p.titulo, p.id, 0, true ) );
	for ( const s of p.secciones ) {
		hijos.push( enlace( s.titulo, s.id, 360, false ) );
	}
}
if ( c.preguntas && c.preguntas.length ) {
	hijos.push( enlace( 'Preguntas frecuentes', 'preguntas', 0, true ) );
	for ( const g of c.preguntas ) {
		hijos.push( enlace( g.titulo, g.id, 360, false ) );
	}
}

// --- Partes
for ( const p of c.partes ) {
	hijos.push( titulo( p.titulo, HeadingLevel.HEADING_1, p.id, true ) );
	hijos.push( new Paragraph( { spacing: { after: 240 }, children: partes( p.resumen, { color: COLOR.gris, italics: true } ) } ) );
	for ( const s of p.secciones ) {
		hijos.push( titulo( s.titulo, HeadingLevel.HEADING_2, s.id, false ) );
		for ( const b of s.bloques ) {
			hijos.push( ...bloque( b ) );
		}
	}
}

// --- Preguntas frecuentes
if ( c.preguntas && c.preguntas.length ) {
	hijos.push( titulo( 'Preguntas frecuentes', HeadingLevel.HEADING_1, 'preguntas', true ) );
	for ( const g of c.preguntas ) {
		hijos.push( titulo( g.titulo, HeadingLevel.HEADING_2, g.id, false ) );
		for ( const q of g.items ) {
			hijos.push( new Paragraph( { heading: HeadingLevel.HEADING_3, children: partes( q.p ) } ) );
			hijos.push( new Paragraph( { children: partes( q.r ) } ) );
		}
	}
}

if ( c.cierre ) {
	hijos.push( new Paragraph( { alignment: AlignmentType.CENTER, spacing: { before: 480 }, children: partes( c.cierre, { bold: true, color: COLOR.verde } ) } ) );
}

const encabezado = ( tam, color, antes, despues ) => ( { run: { font: LETRA, size: tam, bold: true, color }, paragraph: { spacing: { before: antes, after: despues }, keepNext: true, keepLines: true } } );

const doc = new Document( {
	creator: 'Pekokis',
	title: 'Manual de uso · Asistencia Pekokis',
	description: c.intro.replace( /\*\*/g, '' ),
	styles: {
		default: {
			document: { run: { font: LETRA, size: 22, color: COLOR.texto }, paragraph: { spacing: { after: 140, line: 288 } } },
			title: { run: { font: LETRA, size: 52, bold: true, color: COLOR.verde }, paragraph: { spacing: { before: 0, after: 240 }, keepNext: true } },
			heading1: encabezado( 36, COLOR.rosaOscuro, 0, 160 ),
			heading2: encabezado( 27, COLOR.verde, 360, 120 ),
			heading3: encabezado( 22, COLOR.verde, 220, 60 ),
		},
	},
	numbering: {
		config: [
			{ reference: 'pasos', levels: [ { level: 0, format: LevelFormat.DECIMAL, text: '%1.', alignment: AlignmentType.LEFT, style: { run: { bold: true, color: COLOR.rosaOscuro }, paragraph: { indent: { left: 480, hanging: 360 } } } } ] },
			{ reference: 'vinetas', levels: [ { level: 0, format: LevelFormat.BULLET, text: '•', alignment: AlignmentType.LEFT, style: { run: { color: COLOR.rosa }, paragraph: { indent: { left: 480, hanging: 300 } } } } ] },
		],
	},
	sections: [ {
		properties: { page: { size: { width: 11906, height: 16838 }, margin: { top: 1300, bottom: 1300, left: 1300, right: 1300 } } },
		footers: {
			default: new Footer( { children: [ new Paragraph( {
				border: { top: { style: BorderStyle.SINGLE, size: 4, color: COLOR.rosaBorde, space: 6 } },
				children: [
					new TextRun( { text: 'Manual de uso · Asistencia Pekokis', color: COLOR.gris, size: 18, font: LETRA } ),
					new TextRun( { children: [ new PositionalTab( { alignment: PositionalTabAlignment.RIGHT, relativeTo: PositionalTabRelativeTo.MARGIN, leader: PositionalTabLeader.NONE } ), 'Página ', PageNumber.CURRENT, ' de ', PageNumber.TOTAL_PAGES ], color: COLOR.gris, size: 18, font: LETRA } ),
				],
			} ) ] } ),
		},
		children: hijos,
	} ],
} );

Packer.toBuffer( doc ).then( ( buffer ) => {
	fs.writeFileSync( SALIDA, buffer );
	console.log( 'Listo: ' + SALIDA );
} );
