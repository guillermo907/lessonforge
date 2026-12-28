# Recursos para el aula

La colección inicial en español se dirige a primaria y secundaria en México. Los grados y los minutos son orientativos. Cada actividad ofrece una ficha de trabajo, una guía para el docente, una vista para proyectar y cuatro boletos de salida por hoja. Se pueden usar por separado. La selección responde a criterios de uso en clase. No es una clasificación de escuelas ni una validación de resultados académicos.

## Qué se tomó de las colecciones consultadas

| Referencia | Criterio observado | Decisión en Planea tu Clase |
| --- | --- | --- |
| [SEP, fichas de actividades didácticas](https://educacionbasica.sep.gob.mx/multimedia/RSC/BASICA/Documento/201611/201611-3-RSC-UFAM2EHr1g-fichas_introductorias_ok_etc2014.pdf) y [programas sintéticos](https://educacionbasica.sep.gob.mx/wp-content/uploads/2023/11/ACUERDO-08-08-23-Programas-Sinteticos-Fase-2-a-6.pdf) | Preparación, recursos disponibles y trabajo por etapas. | Se indican materiales de bajo costo, bandas de grados, propósito y tiempos. Las materias facilitan la búsqueda. No se ha dictaminado correspondencia con cada proceso de desarrollo de aprendizaje de la SEP. |
| [NRICH, notas docentes de Nine Colours](https://nrich.maths.org/content/id/10560/Nine%20Colours.pdf) | Apoyo para empezar, formas de representación y razonamiento matemático. | En las tiras de fracciones se contrastan tamaño y cantidad de piezas. Al variar el tamaño de la barra hay que revisar el razonamiento. |
| [OpenSciEd, materiales de una unidad](https://openscied.org/knowledge/what-materials-make-up-an-openscied-unit/) | Separación de materiales del alumno y del docente, registro de observaciones y respuestas esperadas. | Los equipos anotan mediciones y argumentan a partir de ellas. El puente de papel admite resultados distintos si se documentan los controles. |
| [ReadWriteThink, inferencias sobre personajes](https://www.readwritethink.org/classroom-resources/lesson-plans/inferring-characters-change) | Modelar la inferencia y buscar indicios del cambio. | En La butaca vacía se detiene la lectura y se distinguen pistas, inferencias y hechos. |
| [British Council, LearnEnglish Kids](https://learnenglishkids.britishcouncil.org/print-make/worksheets/school) | Práctica breve por nivel y archivo de respuestas independiente. | Los juegos de roles contienen vocabulario, un diálogo modelo y un criterio observable de comunicación. |
| [National Geographic Education, Mapping the Classroom](https://education.nationalgeographic.org/resource/mapping-the-classroom/) | Trasladar el lenguaje de ubicación a una representación del espacio. | El alumnado pasa de ubicar mesas en el salón a guiar a otra persona con un croquis y una escala. |
| [Library of Congress, análisis de manuscritos](https://www.loc.gov/static/programs/teachers/getting-started-with-primary-sources/documents/Analyzing_Manuscripts.pdf) | Contrastar observaciones, interpretaciones y preguntas pendientes. | Las simulaciones se identifican como tales. Se contrasta lo que anuncia una invitación con lo que reporta una crónica. |
| [INEHRM, Independencia](https://www.inehrm.gob.mx/es/inehrm/Independencia) y [Constitución de 1917](https://www.inehrm.gob.mx/es/Constitucion1917/Congreso_Constituyente_y_Constitucion_de_1917) | Contexto histórico mexicano. | Las cronologías se presentan como síntesis. No se atribuyen frases inventadas a personajes históricos. |
| [National Gallery of Art, recursos docentes](https://www.nga.gov/stories/articles/free-online-art-learning-resources-students-and-teachers) | La observación da paso a la producción propia. | Hay modelos de contraste, perspectiva y textura. La evaluación considera decisiones visibles en la obra. |
| [SEP, La asamblea escolar](https://educacionbasica.sep.gob.mx/multimedia/RSC/BASICA/Documento/201611/201611-3-RSC-D4PjMSu3ZV-fichero_lengua_indigena_ok_etc_2014.pdf#page=30) | Deliberación y registro de acuerdos. | Los papeles para negociar el uso de la cancha obligan a cotejar minutos, escuchar necesidades y fijar una revisión. |

Los textos de trabajo, preguntas, respuestas y diagramas se elaboraron para esta colección. No se redistribuyen fichas, ilustraciones ni claves de los sitios consultados. Los portales sirven como referentes de diseño didáctico y contexto.

## Criterios de edición y revisión

- Mantener la ficha del alumno libre de claves. Incluir la lectura, los datos, la lámina o las piezas que requiere la tarea. Las tareas experimentales indican los materiales adicionales.
- Proponer tres consignas con criterios de corrección y una pregunta de transferencia individual. En problemas abiertos, aceptar soluciones razonadas distintas del ejemplo.
- Reservar una intervención para el error más probable y una extensión para quien termina antes. Evitar depender de conexión, impresora a color o tabletas por alumno.
- Verificar unidades, cálculos, posibilidad de resolver las consignas y claridad en fotocopia. Probar con docentes y alumnos antes de afirmar eficacia en el aula. Registrar tiempo real, dudas y ejemplos de trabajos para ajustar dificultad.

## Acceso y descargas

- Los visitantes pueden explorar y proyectar los 30 materiales gratuitos. La primera descarga exitosa permite volver a bajar los tres documentos de esa actividad en el mismo navegador. La sesión y la cookie `aula_sample` recuerdan su identificador durante un máximo de un año en la cookie. Borrar los datos del navegador reinicia esta cortesía.
- Para descargar otra actividad gratuita, la persona puede registrarse sin tarjeta o iniciar sesión. Al volver, el PDF elegido queda como primera opción. El registro gratuito permite descargar los 30 materiales.
- Los 34 materiales premium requieren Pro o Max. La tarjeta permite consultar planes o buscar una alternativa gratuita de la misma materia.

## Operación

La ruta principal es `/recursos`. Al añadir un material en `app/recursos/<materia>.php`, conservar el identificador y añadir su pareja de pregunta y criterio en `exit.php`. Definir la composición en `app/recursos/layouts/<materia>.php`, agregar la ilustración en `assets/aula/<identificador>.jpg` y describir la acción que se realiza sobre ella. Los diagramas de precisión se encuentran en `app/recursos/figures.php`. El campo `free` del registro controla el acceso. La ficha premium se entrega únicamente a planes Pro y Max. La ruta comprueba el plan antes de emitir cualquier PDF. El catálogo no usa créditos de generación ni necesita tablas nuevas.

Ejecutar `npm test` para validar el catálogo y `node tests/recursos.cjs` con Playwright, Chrome y el entorno local de `npm run dev` para comprobar la navegación, descargas y proyección. La compilación completa incluye el catálogo detrás de la protección del directorio `app`.
