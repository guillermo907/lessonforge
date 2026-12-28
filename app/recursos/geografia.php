<?php
return [
aulaItem('croquis',true,2,20,'El camino a la biblioteca','Seguir rutas en un croquis usando puntos cardinales y distancias.',
'diagram','El norte está arriba. Cada paso entre dos puntos vecinos mide 100 m. Puedes moverte por las líneas horizontales y verticales, nunca en diagonal.',['map','Cuadrícula de tres por tres. Norte arriba. Filas de oeste a este. Parque, cine, biblioteca. Banco, plaza, tienda. Escuela, mercado, museo.'],[
['Desde la escuela avanza dos pasos al norte y uno al este. ¿Dónde llegas?','Al cine, pasando por el banco y el parque.'],
['Traza un camino de la escuela a la biblioteca que pase por la plaza. Escribe las direcciones.','Una opción es este, norte, norte y este. Acepta otras rutas que pasen por la plaza.'],
['¿Cuánto mide la ruta más corta? Explica por qué no puedes usar menos pasos.','400 m. Se necesitan al menos dos pasos al norte y dos al este.']],
'En parejas, una persona guía con palabras y la otra mueve una ficha. Cambien papeles para comprobar la ruta.',
'Si confunden este y oeste, marquen E en el margen derecho y O en el izquierdo. Eviten girar la ficha impresa.',
'¿Cuántas rutas mínimas pasan por la plaza? Hay dos maneras de llegar a ella y dos de salir, cuatro en total.'),
aulaItem('en-el-salon',true,1,15,'¿Dónde está mi mochila?','Describir posiciones en un plano visto desde arriba.',
'diagram','Mira el salón desde arriba. La parte de arriba del dibujo es el frente del salón. Mantén la hoja en esa posición.',['room','Frente con pizarrón. Dos filas de tres mesas. Atrás, puerta a la izquierda y estante a la derecha.'],[
['Dibuja una mochila sobre la mesa del centro de la primera fila.','Debe quedar al centro de la fila más cercana al pizarrón.'],
['Pon una X en la mesa de atrás más cercana a la puerta.','Mesa izquierda de la segunda fila.'],
['Explica a una pareja cómo encontrar la mesa más cercana al estante.','Está en la fila de atrás, a la derecha del dibujo.']],
'Forma dos filas de tres rectángulos de papel. Señala el frente y la puerta antes de comparar el modelo con el plano.',
'Si cuentan filas desde abajo, deslicen un dedo desde el pizarrón hasta tocar la primera fila.',
'Cambien la puerta de lado en un segundo plano. ¿Qué respuesta cambia? La mesa marcada con X.'),
aulaItem('lluvias',true,3,25,'Dos pueblos y la lluvia','Comparar la cantidad y distribución de la precipitación entre dos lugares.',
'table','Estas localidades imaginarias registraron la lluvia de cuatro meses en milímetros. La cooperativa desea aprovechar el agua de lluvia a lo largo del periodo.',[
['Localidad','Junio','Julio','Agosto','Sept.'],['Pino','20','40','60','80'],['Palma','5','5','180','10']],[
['Suma la precipitación del periodo en cada lugar. ¿Hay empate?','Ambas suman 200 mm.'],
['¿Qué fracción de la lluvia de Palma se concentró en agosto? Exprésala como porcentaje.','180/200 equivale al 90 %.'],
['¿Dónde sería más importante guardar el agua de agosto para septiembre? Justifica con dos datos.','En Palma si las necesidades son iguales. Pasa de 180 a 10 mm, frente a los 80 mm de Pino en septiembre.']],
'Pide anticipar si dos lugares con la misma lluvia acumulada necesitan el mismo almacenamiento. Comparen columnas.',
'Si confunden un mes con un año, delimita con una llave los cuatro meses disponibles y nombra el periodo.',
'Representen ambos lugares con barras a la misma escala. Un cuadro puede equivaler a 5 mm.'),
aulaItem('densidad-urbana',true,4,25,'Muchos habitantes, poco espacio','Calcular densidad de población y explicar las limitaciones de un promedio.',
'table','Censo ficticio de tres municipios. Las superficies incluyen tanto las zonas habitadas como los terrenos sin viviendas.',[
['Municipio','Habitantes','Área (km²)'],['Río','36 000','120'],['Monte','60 000','300'],['Isla','8 000','10']],[
['Calcula habitantes por km² y ordena de mayor a menor densidad.','Isla 800, Río 300 y Monte 200 hab/km².'],
['¿Coinciden el mayor número de habitantes y la mayor densidad? Explica.','No. Monte tiene más habitantes, pero también una superficie treinta veces mayor que Isla.'],
['¿Sirve la densidad municipal para elegir la esquina de una nueva escuela? Pide dos datos adicionales.','Es insuficiente. Harían falta, por ejemplo, población en edad escolar por colonia y tiempos de traslado.']],
'Pide imaginar igual cantidad de fichas en una hoja entera y en media hoja. Pregunta qué cambia al comprimir el espacio.',
'Si invierten el cociente, lean hab/km² como personas en cada kilómetro cuadrado.',
'Calculen la densidad conjunta. Dividan 104 000 entre 430, cerca de 242 hab/km².'),
aulaItem('paisaje',false,1,15,'Lo que vemos en el valle','Distinguir elementos naturales y construcciones humanas de un paisaje.',
'cards','En el dibujo de un valle aparecen estas seis cosas. Recorta y forma dos familias según su origen.',['Un río','Un puente','Una montaña','Una carretera','Una escuela','Una nube'],[
['Escribe o dibuja lo que se formó sin que nadie lo construyera.','Río, montaña y nube.'],
['¿Qué construyó la gente? Elige algo que sirva para cruzar el río.','Puente, carretera y escuela. El puente sirve para cruzar.'],
['Dibuja un paisaje con una tarjeta de cada familia. Explica cómo se relacionan.','Por ejemplo, una carretera que rodea una montaña. Valora que se vean los dos elementos y su relación.']],
'Lee las tarjetas y ofrece clasificar señalando. Pregunta cuál podría verse antes de que hubiera un pueblo.',
'Si agrupan por tamaño, vuelve a la pregunta «¿Quién lo construyó?». Acepta que se mencionen cambios humanos en el río.',
'Agrega una presa. Identifica qué parte construyen las personas y qué parte es agua.'),
aulaItem('coordenadas',false,2,20,'Mensajes en el tablero','Localizar lugares con claves de columna y fila.',
'table','Lee primero la letra de la columna y después el número de fila. Una raya señala una casilla libre. Usa un lápiz como ficha.',[
['Fila','A','B','C','D'],['1','Lago','—','Pozo','—'],['2','—','Torre','—','Pino'],['3','Panadería','—','—','—'],['4','—','—','Cueva','Faro']],[
['Escribe las claves de torre, pino y cueva.','B2, D2 y C4.'],
['Desde A3 avanza dos casillas a la derecha y dos hacia arriba. ¿Qué encuentras?','C1, el pozo.'],
['Marca un tesoro en una casilla libre y escribe dos instrucciones desde el faro.','Por ejemplo, B3. Desde D4 avanzar dos a la izquierda y una arriba. Comprueba la ruta de cada pareja.']],
'Modela B1 colocando un dedo en B y otro en 1 hasta que se crucen. Jueguen por turnos sin mostrar la respuesta.',
'Si invierten la clave, escribe en dos espacios «columna» y «fila» junto al tablero.',
'Inventen dos rutas distintas del lago al faro sin movimientos diagonales.'),
aulaItem('escala',false,3,25,'Una excursión a escala','Convertir longitudes de un mapa a distancias reales en kilómetros.',
'table','En el mapa original, 1 cm representa 500 m. La tabla ya incluye las medidas tomadas con regla. No midas la impresión.',[
['Tramo','En el mapa','En el terreno'],['Escuela a puente','3 cm',''],['Puente a lago','4.5 cm',''],['Lago a escuela','6 cm','']],[
['Completa la tabla en metros.','1 500 m, 2 250 m y 3 000 m.'],
['Compara el camino directo al lago con el que pasa por el puente. ¿Cuánto se ahorra?','Por el puente son 3 750 m. El camino directo ahorra 750 m.'],
['Suma los tres tramos y expresa la distancia del circuito en kilómetros.','6 750 m equivalen a 6.75 km.']],
'Dibuja una barra de un centímetro en el pizarrón de forma esquemática. Divídela en mitades y asigna 250 m a cada mitad.',
'Si leen 4.5 como 45, separen cuatro centímetros completos de medio centímetro.',
'En otro mapa 1 cm representa 1 km. El recorrido completo mediría 6.75 cm.'),
aulaItem('cuenca',false,4,30,'Decisiones río abajo','Usar una red fluvial para delimitar posibles orígenes de un cambio en el agua.',
'diagram','Los números son lecturas de turbidez en la misma unidad y al mismo tiempo. Una cifra alta indica más partículas en suspensión. Las flechas muestran la dirección del agua. Datos simulados.',['river','Norte 4 y Sur 18 desembocan en Unión 11. Aguas abajo se encuentra Valle 12.'],[
['¿Qué rama aporta agua más turbia a Unión? Calcula la diferencia entre ramas.','Sur, con 18 frente a 4 en Norte. La diferencia es 14 unidades.'],
['¿La medición de Valle permite culpar a una obra situada allí por el valor de Sur?','No. Valle está aguas abajo y los datos no identifican una causa.'],
['Propón dos puntos de medición para investigar una obra sobre la rama Sur.','Justo antes y después de la obra en la misma rama, repitiendo en horarios comparables.']],
'Recorran las flechas con el dedo. Pide distinguir la dirección del agua del sentido en que investigarían el origen.',
'Si suman las lecturas como cantidades de agua, separa la medida de turbidez del caudal. No se conocen los caudales.',
'¿Qué más medirías durante una lluvia? Por ejemplo, caudal y turbidez en intervalos iguales.'),
];
