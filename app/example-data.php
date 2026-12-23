<?php
// Source-free AI quality-check samples, including Spanish translations of two assessments.
return json_decode(<<<'JSON'
{
  "en/water-cycle": {
    "title": "Water Cycle: Where Does the Water Go?",
    "brief": {
      "type": "lesson",
      "topic": "Water Cycle: Where Does the Water Go?",
      "subject": "Science",
      "grade": "Grade 5",
      "language": "en",
      "source": "",
      "objective": ""
    },
    "content": {
      "title": "Water Cycle: Where Does the Water Go?",
      "lessons": [
        {
          "title": "Water Cycle: From Puddle to Cloud and Back",
          "objectives": [
            "Describe how heating changes liquid water into water vapor during the investigation.",
            "Use observations to explain how cooling water vapor forms liquid droplets.",
            "Predict how changing sunlight or air temperature could affect water moving through the water cycle."
          ],
          "slides": [
            {
              "title": "A Puddle That Shrinks",
              "bullets": [
                "After a sunny day, a puddle may be smaller even when no one has soaked it up.",
                "Some liquid water changes into water vapor, a gas that spreads through the air.",
                "This change is called evaporation; sunlight can provide energy that speeds it up.",
                "Water vapor is usually invisible, so we infer it from changes such as a shrinking puddle."
              ],
              "notes": "Ask learners where puddle water might go if it is not absorbed or carried away. The check is answered by evaporation: liquid water becomes water vapor that enters the air. A likely misconception is that water simply disappears; emphasize that it changes form and moves.",
              "visual_suggestion": "Sketch a small sunny puddle beside a larger puddle, with arrows rising from the sunny one into the air.",
              "check_question": "What is the name for liquid water changing into water vapor?"
            },
            {
              "title": "Water Vapor Cools",
              "bullets": [
                "Air can contain water vapor, even when the vapor cannot be seen.",
                "When water vapor cools, some of it changes into tiny liquid water droplets.",
                "This change is called condensation; droplets on a cool cup are one familiar example.",
                "Many tiny droplets gathered in the air form a cloud."
              ],
              "notes": "Connect the cup example to water vapor in air cooling against a cold surface. The check is condensation. Learners may think clouds are made of water vapor; clarify that visible clouds are mainly tiny liquid droplets or ice crystals.",
              "visual_suggestion": "Sketch a cold cup with droplets on its outside and a few arrows showing moist air cooling near the cup.",
              "check_question": "What process forms liquid droplets when water vapor cools?"
            },
            {
              "title": "From Clouds to Ground",
              "bullets": [
                "Cloud droplets can join together and grow larger.",
                "When droplets or ice crystals become heavy enough, water falls as precipitation.",
                "Rain, snow, sleet, and hail are forms of precipitation.",
                "Water may collect in rivers, lakes, oceans, or the ground, where it can move again."
              ],
              "notes": "Use the examples to distinguish precipitation from water collecting after it reaches the ground. The check is rain, snow, sleet, or hail falling from clouds. A likely misconception is that all precipitation is rain; explain that temperature and conditions affect its form.",
              "visual_suggestion": "Sketch one cloud with rain over a stream and snow over a nearby hill, with arrows pointing down.",
              "check_question": "What is the term for water falling from clouds as rain or snow?"
            },
            {
              "title": "Water Moves in Many Paths",
              "bullets": [
                "After rain, water can flow over land into a stream; this movement is runoff.",
                "Some water soaks into soil and becomes groundwater stored beneath the surface.",
                "Plants take up water, and water can return to the air from their leaves.",
                "The water cycle has no single first stage; water keeps changing form and moving among places."
              ],
              "notes": "Trace a concrete path from rain to stream, then back to the air through evaporation. The check is that runoff is water flowing over land into streams or other lower places. Learners may assume every drop follows the same route; highlight that water can take different paths.",
              "visual_suggestion": "Sketch rain falling on a hillside, with one arrow flowing over land to a stream and another arrow pointing into soil.",
              "check_question": "What do we call water flowing over land toward a stream?"
            },
            {
              "title": "Explain a New Water Path",
              "bullets": [
                "Start with a specific event: rain falls onto a warm parking lot beside a storm drain.",
                "Some water flows over the pavement into the drain and onward to a stream as runoff.",
                "Later, energy from the Sun can help water at the stream evaporate into the air.",
                "If the water vapor cools, it can condense into droplets; explain each change using observations."
              ],
              "notes": "Ask learners to build a cause-and-effect explanation from the stated rain event, rather than naming an unexplained first stage of the cycle. The check is that water flowing over the pavement to the drain is runoff. A likely misconception is that water moves directly from a drain into a cloud; require the intermediate changes and evidence.",
              "visual_suggestion": "Sketch a labeled sequence from rain on pavement to storm drain to stream, then upward arrows to air and a cloud.",
              "check_question": "In this example, what process moves rainwater over pavement into the storm drain?"
            }
          ],
          "vocabulary": [
            {
              "term": "Evaporation",
              "definition": "The change in which liquid water becomes water vapor, a gas."
            },
            {
              "term": "Water vapor",
              "definition": "Water in gas form, usually invisible in the air."
            },
            {
              "term": "Condensation",
              "definition": "The change in which water vapor cools and becomes liquid droplets."
            },
            {
              "term": "Precipitation",
              "definition": "Water that falls from clouds as rain, snow, sleet, or hail."
            },
            {
              "term": "Runoff",
              "definition": "Water that flows over the land toward a stream, lake, or other low place."
            },
            {
              "term": "Groundwater",
              "definition": "Water stored beneath Earth's surface in soil and rock spaces."
            }
          ],
          "hook": "A wet patch on the playground is gone by lunchtime. Where could its water have gone, and what evidence could help you explain it?",
          "activity": {
            "materials": [
              "Two clear cups or jars",
              "A small amount of water",
              "Plastic wrap",
              "A rubber band",
              "A few ice cubes",
              "A sunny windowsill or a warm indoor spot",
              "Paper and pencil"
            ],
            "steps": [
              "Pour the same small amount of water into each cup and mark the water level on the outside.",
              "Cover one cup tightly with plastic wrap secured by a rubber band; leave the other cup uncovered.",
              "Place both cups side by side in a sunny windowsill or warm indoor spot for about 30 minutes. Do not drink the water.",
              "Observe and record the water levels. Look for droplets on the inside of the covered cup's plastic wrap.",
              "Place a few ice cubes on top of the plastic wrap over the covered cup, wait several minutes, and record any change in the droplets.",
              "Use your observations to explain where liquid water changed into vapor and where vapor changed back into liquid."
            ],
            "support": "Use a simple observation table with columns labeled before, after, and evidence. Offer sentence frames: “The water level changed by…” and “Droplets appeared when…”. If sunlight is unavailable, use a warm indoor location and allow extra time; results may be subtle.",
            "extension": "Predict what would change if the cups were kept in a cooler place. Then test the prediction by comparing cups in a warm location and a cooler location for the same amount of time; use the observed levels and droplets as evidence."
          },
          "exit_ticket": [
            {
              "prompt": "In the investigation, droplets appeared on the cooler plastic wrap. Name the process that formed them and explain what changed.",
              "answer": "Condensation formed the droplets: water vapor cooled and changed into liquid water."
            },
            {
              "prompt": "A school garden receives rain, and some water flows across the soil into a nearby ditch. What is this movement called? Explain how you know.",
              "answer": "It is runoff because water is flowing over the land toward a lower place, the ditch."
            }
          ]
        }
      ],
      "worksheet": {
        "instructions": "Complete all five tasks independently. For choice tasks, select the one best answer. For written tasks, explain your reasoning clearly.",
        "questions": [
          {
            "kind": "choice",
            "prompt": "Which situation shows condensation?",
            "choices": [
              "Water vapor cools and forms droplets on the outside of a chilled bottle.",
              "Liquid water warms and becomes vapor above a sunlit pond.",
              "Rain flows over a sloped field into a nearby stream."
            ],
            "answer": "Water vapor cools and forms droplets on the outside of a chilled bottle."
          },
          {
            "kind": "choice",
            "prompt": "Which situation is an example of precipitation?",
            "choices": [
              "Water vapor cools into droplets that gather in a cloud.",
              "Snow falls from a cloud onto a mountain.",
              "Water from a lawn soaks down into the soil."
            ],
            "answer": "Snow falls from a cloud onto a mountain."
          },
          {
            "kind": "short",
            "prompt": "A puddle dries faster on a warm, sunny day than on a cool, cloudy day. Explain how the changed conditions affect the water.",
            "choices": [],
            "answer": "Sunlight and warmth provide energy that speeds evaporation, so liquid water changes into water vapor more quickly."
          },
          {
            "kind": "short",
            "prompt": "Draw or describe two possible paths for rain that lands on a hillside. Label where water moves over land and where it moves into the ground.",
            "choices": [],
            "answer": "A complete response shows one path flowing over the land as runoff toward a stream, and another path soaking into soil and becoming groundwater."
          },
          {
            "kind": "blank",
            "prompt": "Water stored beneath Earth's surface in soil and rock spaces is called ___.",
            "choices": [],
            "answer": "groundwater"
          }
        ]
      },
      "quiz": {
        "instructions": "Answer each task independently. Choose one answer for choice tasks. Write complete, evidence-based responses for short tasks.",
        "questions": [
          {
            "kind": "choice",
            "prompt": "Which example shows runoff?",
            "choices": [
              "Water from a garden hose soaks into dry soil.",
              "Rainwater flows along a street into a storm drain.",
              "Water vapor cools and forms droplets on a bathroom mirror."
            ],
            "answer": "Rainwater flows along a street into a storm drain."
          },
          {
            "kind": "choice",
            "prompt": "Which situation best shows evaporation?",
            "choices": [
              "A wet sidewalk dries as liquid water changes into vapor in warm air.",
              "A cloud releases rain onto a field.",
              "Water vapor forms tiny droplets on a cool window."
            ],
            "answer": "A wet sidewalk dries as liquid water changes into vapor in warm air."
          },
          {
            "kind": "choice",
            "prompt": "Which example shows water entering the ground and becoming groundwater?",
            "choices": [
              "Rain runs downhill from a driveway into a pond.",
              "Water soaks through soil and collects in spaces below the surface.",
              "Water vapor cools and forms a cloud."
            ],
            "answer": "Water soaks through soil and collects in spaces below the surface."
          },
          {
            "kind": "short",
            "prompt": "A cloud's tiny droplets grow larger and fall as rain. Name what the falling rain is called, and explain how the droplets can become heavy enough to fall.",
            "choices": [],
            "answer": "The falling rain is precipitation. Tiny cloud droplets can join and grow; when they become heavy enough, they fall."
          },
          {
            "kind": "short",
            "prompt": "A student says, “The water cycle must start with rain.” Correct the statement and give one possible path beginning with rain falling on a warm roof.",
            "choices": [],
            "answer": "The water cycle has no unique first stage because water moves repeatedly among places and forms. One possible path is rain falls on the roof, flows into a gutter and stream as runoff, evaporates with energy from the Sun, then cools and condenses into droplets."
          }
        ]
      },
      "theme": "tide"
    }
  },
  "en/water-cycle-early": {
    "title": "Water Changes and Moves",
    "brief": {
      "type": "lesson",
      "topic": "Water Changes and Moves",
      "subject": "Science",
      "grade": "Grade 1",
      "language": "en",
      "source": "",
      "objective": ""
    },
    "content": {
      "title": "Water Changes and Moves",
      "lessons": [
        {
          "title": "Where Does Water Go?",
          "objectives": [
            "Point to water as it warms, cools, and falls.",
            "Draw arrows to show water moving between places.",
            "Sequence water events after rain begins.",
            "Name one way people can observe water changing."
          ],
          "slides": [
            {
              "title": "Rain Leaves Puddles",
              "bullets": [
                "Rain can make a puddle.",
                "Sunlight can warm the puddle.",
                "A puddle can get smaller.",
                "Some water moves into the air."
              ],
              "notes": "Ask learners to recall a puddle after rain. The check answer is that sunlight can warm it. A smaller puddle does not mean the water disappeared; some water moved into the air or ground.",
              "visual_suggestion": "Draw a puddle beside a sun, then draw one arrow upward.",
              "check_question": "What can warm a puddle?"
            },
            {
              "title": "Water Moves Into Air",
              "bullets": [
                "Warm water can move into air.",
                "We cannot see this water well.",
                "This change is called evaporation.",
                "A wet shirt can dry outside."
              ],
              "notes": "Say that warmth helps water move into the air. The check answer is evaporation. Some learners may think the shirt's water is gone; explain that water has moved into the air.",
              "visual_suggestion": "Draw a wet shirt in sunshine with small arrows rising.",
              "check_question": "What is water moving into air called?"
            },
            {
              "title": "Clouds Hold Tiny Drops",
              "bullets": [
                "Air can cool as it rises.",
                "Water can gather into tiny drops.",
                "Many tiny drops can form clouds.",
                "This change is called condensation."
              ],
              "notes": "Point upward, then make a cloud shape with your hands. The check answer is condensation. A cloud is not a puff of smoke; it holds tiny water drops.",
              "visual_suggestion": "Draw rising arrows ending at a cloud with tiny dots.",
              "check_question": "What can tiny water drops form?"
            },
            {
              "title": "Water Falls From Clouds",
              "bullets": [
                "Cloud drops can join together.",
                "Heavy drops can fall as rain.",
                "Rain is one kind of precipitation.",
                "Snow and hail also fall from clouds."
              ],
              "notes": "Ask learners to show falling rain with their fingers. The check answer is clouds. Rain is not the only precipitation; snow and hail can also fall from clouds.",
              "visual_suggestion": "Draw a cloud above a garden, with rain falling down.",
              "check_question": "Where can rain begin?"
            },
            {
              "title": "Water Keeps Moving",
              "bullets": [
                "Rain can fill a puddle or stream.",
                "The sun can warm that water.",
                "Water can move into air again.",
                "The same water can move many times."
              ],
              "notes": "Start the sequence with rain falling into a puddle. The check answer is that the sun can warm the puddle water. Learners may search for one first stage; explain that water keeps moving, so we can start with a chosen event.",
              "visual_suggestion": "Draw rain, a puddle, rising arrows, and a cloud.",
              "check_question": "What can warm puddle water?"
            }
          ],
          "vocabulary": [
            {
              "term": "water cycle",
              "definition": "Water moving through air, clouds, and land."
            },
            {
              "term": "evaporation",
              "definition": "Warm water moving into the air."
            },
            {
              "term": "condensation",
              "definition": "Tiny water drops gathering in cool air."
            },
            {
              "term": "precipitation",
              "definition": "Water falling from clouds as rain, snow, or hail."
            },
            {
              "term": "puddle",
              "definition": "A small pool of water on the ground."
            },
            {
              "term": "cloud",
              "definition": "A group of tiny water drops in the sky."
            }
          ],
          "hook": "Have you seen a puddle shrink after sunshine? Where might its water go?",
          "activity": {
            "materials": [
              "One clear cup",
              "A little room-temperature water",
              "A sunny window or warm room",
              "A paper towel",
              "Crayons or pencils"
            ],
            "steps": [
              "Draw a line where the water starts.",
              "Place the cup in a warm, safe spot.",
              "Look again later with an adult.",
              "Mark any change in the water line.",
              "Draw arrows showing water moving upward.",
              "Tell or draw where the water might go."
            ],
            "support": "Use a small cup and adult help. Offer sun, cup, and cloud drawings to point to. Learners may answer by speaking or drawing.",
            "extension": "Compare a damp paper towel in sunlight and shade. Draw which one dries sooner and tell why."
          },
          "exit_ticket": [
            {
              "prompt": "Draw arrows from a warm puddle. Where can its water move?",
              "answer": "Model: Draw arrows upward from the puddle into the air. Accept an oral answer saying the water moves into the air."
            },
            {
              "prompt": "After rain fills a puddle, what can happen next?",
              "answer": "Model: The sun warms the puddle, and some water moves into the air. Accept either event in a sensible sequence."
            }
          ]
        }
      ],
      "worksheet": {
        "instructions": "Read each task. Point, draw, or write your answer.",
        "questions": [
          {
            "kind": "choice",
            "prompt": "Which example shows evaporation?",
            "choices": [
              "A wet sidewalk dries in warm sunshine.",
              "Tiny drops gather on a cool glass.",
              "Rain falls from a dark cloud."
            ],
            "answer": "A wet sidewalk dries in warm sunshine."
          },
          {
            "kind": "choice",
            "prompt": "Which example shows precipitation?",
            "choices": [
              "Snow falls onto a playground.",
              "A puddle shrinks on a sunny day.",
              "Tiny drops gather inside a cloud."
            ],
            "answer": "Snow falls onto a playground."
          },
          {
            "kind": "short",
            "prompt": "Draw a cloud with tiny water drops.",
            "choices": [],
            "answer": "Criteria: Draw a cloud shape and several small drops inside or on it."
          },
          {
            "kind": "short",
            "prompt": "Name one place rainwater can collect.",
            "choices": [],
            "answer": "Accept a puddle, lake, river, stream, or ocean."
          },
          {
            "kind": "blank",
            "prompt": "A cloud can hold tiny water ___.",
            "choices": [],
            "answer": "drops"
          }
        ]
      },
      "quiz": {
        "instructions": "Choose, draw, or write one answer for each task.",
        "questions": [
          {
            "kind": "choice",
            "prompt": "Which example shows condensation?",
            "choices": [
              "Tiny drops form on a cold cup.",
              "A wet shirt dries in warm air.",
              "Rainwater runs along a street."
            ],
            "answer": "Tiny drops form on a cold cup."
          },
          {
            "kind": "choice",
            "prompt": "A puddle gets smaller on a sunny day. What likely happened?",
            "choices": [
              "Some water moved into the air.",
              "Some water gathered into cloud drops.",
              "Some water fell from a cloud."
            ],
            "answer": "Some water moved into the air."
          },
          {
            "kind": "choice",
            "prompt": "Which example is water gathering into tiny drops?",
            "choices": [
              "Cloud drops form as air cools.",
              "Warm lake water moves into the air.",
              "Rain falls onto a garden."
            ],
            "answer": "Cloud drops form as air cools."
          },
          {
            "kind": "short",
            "prompt": "Start with rain falling into a puddle. Draw or tell what could happen next.",
            "choices": [],
            "answer": "Model: The sun warms the puddle water, and some water moves into the air. Accept either event as a possible next step."
          },
          {
            "kind": "short",
            "prompt": "How can you safely watch water change?",
            "choices": [],
            "answer": "Accept watching a small cup of water in a warm place with adult help, then checking its level later."
          }
        ]
      },
      "theme": "grove"
    }
  },
  "en/fractions": {
    "title": "Fractions: Equal Parts and Comparisons",
    "brief": {
      "type": "worksheet",
      "topic": "Fractions: Equal Parts and Comparisons",
      "subject": "Mathematics",
      "grade": "Grade 3",
      "language": "en",
      "source": "",
      "objective": ""
    },
    "content": {
      "title": "Fractions: Equal Parts and Comparisons",
      "worksheet": {
        "instructions": "Read each question carefully. Choose one answer, write a short answer, or fill in the blank as directed.",
        "questions": [
          {
            "kind": "choice",
            "prompt": "A whole sandwich is cut into 4 equal pieces. What fraction is 1 piece?",
            "choices": [
              "1/4",
              "1/3",
              "1/5"
            ],
            "answer": "1/4"
          },
          {
            "kind": "choice",
            "prompt": "Two same-size cakes are each cut into 6 equal pieces. Which fraction is larger: 4 pieces of one cake or 2 pieces of the other?",
            "choices": [
              "4/6",
              "2/6",
              "They are equal"
            ],
            "answer": "4/6"
          },
          {
            "kind": "short",
            "prompt": "Draw one circle split into 3 equal parts. Shade 2 parts. Write the fraction you shaded.",
            "choices": [],
            "answer": "Model: A circle divided into 3 equal parts, with 2 parts shaded. Fraction: 2/3."
          },
          {
            "kind": "short",
            "prompt": "Mia eats 3 of 8 equal slices of a pie. What fraction of the pie is left?",
            "choices": [],
            "answer": "5/8"
          },
          {
            "kind": "blank",
            "prompt": "A whole strip is split into 5 equal parts. If 2 parts are shaded, the shaded fraction is ___.",
            "choices": [],
            "answer": "2/5"
          }
        ]
      },
      "theme": "iris"
    }
  },
  "en/world-war-i": {
    "title": "World War I: Causes, Events, and Consequences",
    "brief": {
      "type": "quiz",
      "topic": "World War I: Causes, Events, and Consequences",
      "subject": "History",
      "grade": "Grade 8",
      "language": "en",
      "source": "",
      "objective": ""
    },
    "content": {
      "title": "World War I: Causes, Events, and Consequences",
      "quiz": {
        "instructions": "Answer all five questions. For choice questions, select one option. For short-answer questions, use specific historical evidence.",
        "questions": [
          {
            "kind": "choice",
            "prompt": "Which event was the immediate trigger for the July Crisis of 1914?",
            "choices": [
              "The assassination of Archduke Franz Ferdinand in Sarajevo",
              "Germany's invasion of Belgium",
              "The sinking of the Lusitania"
            ],
            "answer": "The assassination of Archduke Franz Ferdinand in Sarajevo"
          },
          {
            "kind": "choice",
            "prompt": "Which example best shows how alliance commitments helped widen the war in 1914?",
            "choices": [
              "Russia mobilized in support of Serbia, and Germany declared war on Russia",
              "Britain entered the war after Germany invaded Belgium",
              "The United States entered the war after unrestricted submarine warfare resumed"
            ],
            "answer": "Russia mobilized in support of Serbia, and Germany declared war on Russia"
          },
          {
            "kind": "choice",
            "prompt": "Which wartime development most directly contributed to the United States declaring war on Germany in 1917?",
            "choices": [
              "Germany resumed unrestricted submarine warfare",
              "Germany invaded Belgium",
              "Austria-Hungary declared war on Serbia"
            ],
            "answer": "Germany resumed unrestricted submarine warfare"
          },
          {
            "kind": "short",
            "prompt": "A student says the assassination of Franz Ferdinand alone caused World War I. Explain why this is an incomplete explanation, identifying two broader conditions that helped turn the crisis into a wider war.",
            "choices": [],
            "answer": "The assassination was the immediate trigger, but it did not by itself make a general European war inevitable. For example, military planning and mobilization made leaders fear that delay would leave them at a disadvantage, while rival alliances and tensions among European powers helped draw additional countries into the conflict."
          },
          {
            "kind": "short",
            "prompt": "After the war, the Treaty of Versailles required Germany to accept responsibility for the war and pay reparations. Explain one way these terms could contribute to later political instability, without claiming they were the sole cause of World War II.",
            "choices": [],
            "answer": "The terms could fuel resentment and political anger in Germany, making it easier for leaders to gain support by promising to overturn the settlement. However, the treaty was only one factor among several in the later rise of conflict."
          }
        ]
      },
      "theme": "clay"
    }
  },
  "es/water-cycle": {
    "title": "Ciencias: El ciclo del agua",
    "brief": {
      "type": "lesson",
      "topic": "Ciencias: El ciclo del agua",
      "subject": "Science",
      "grade": "Grade 3",
      "language": "es",
      "source": "",
      "objective": ""
    },
    "content": {
      "title": "Ciencias: El ciclo del agua",
      "lessons": [
        {
          "title": "El agua cambia y viaja",
          "objectives": [
            "Ordenar las etapas del ciclo del agua a partir de un evento concreto.",
            "Observar cómo el calor y el enfriamiento cambian el agua durante una investigación sencilla.",
            "Explicar con un ejemplo cómo el agua vuelve a reunirse en la superficie terrestre."
          ],
          "slides": [
            {
              "title": "¿A dónde se fue el charco?",
              "bullets": [
                "Después de la lluvia, un charco puede verse grande en el patio.",
                "Algunas horas de sol después, el charco se hace más pequeño.",
                "El agua no desapareció: parte se convirtió en vapor y subió al aire.",
                "El agua sigue viajando entre la superficie de la Tierra y el aire."
              ],
              "notes": "Pregunta qué pudo pasar con el charco y escucha las ideas antes de explicar. Para el chequeo, una respuesta posible es que parte del agua se convirtió en vapor y subió al aire; aclara que no desapareció. Algunos estudiantes pueden pensar que el sol hizo que toda el agua se esfumara de golpe.",
              "visual_suggestion": "Dibuja el mismo charco bajo el sol en dos momentos, primero grande y luego pequeño, con flechas hacia arriba.",
              "check_question": "¿Qué le pasó a parte del agua del charco cuando recibió calor?"
            },
            {
              "title": "El agua sube y forma nubes",
              "bullets": [
                "La evaporación ocurre cuando el agua líquida recibe calor y se vuelve vapor.",
                "El vapor de agua es agua en forma de gas y puede subir por el aire.",
                "En zonas más frías del aire, el vapor se enfría y forma gotitas: eso es condensación.",
                "Muchas gotitas juntas forman nubes, como las que ves sobre una montaña."
              ],
              "notes": "Conecta la evaporación del charco con el vapor que sube y la condensación que forma gotitas. Para el chequeo, el vapor se enfría y se convierte en gotitas de agua. Una confusión común es pensar que las nubes son vapor invisible; explica que están formadas por gotitas de agua o cristales de hielo.",
              "visual_suggestion": "Dibuja una olla de agua caliente, vapor que sube y pequeñas gotitas agrupadas en una nube.",
              "check_question": "¿Qué cambio ocurre cuando el vapor se enfría y forma gotitas?"
            },
            {
              "title": "De las nubes a la superficie",
              "bullets": [
                "Cuando las gotitas o los cristales de hielo de una nube se juntan y pesan, pueden caer.",
                "La lluvia, la nieve y el granizo son formas de precipitación.",
                "El agua que cae puede llegar a un río, a un lago, al suelo o al mar.",
                "Por ejemplo, después de una lluvia, el agua puede correr por una ladera hasta un arroyo."
              ],
              "notes": "Pide ejemplos de precipitación que hayan visto o conozcan. Para el chequeo, la nieve que cae de una nube es precipitación. No confundas precipitación con acumulación: la primera es la caída desde las nubes y la segunda es el agua que se reúne en la superficie.",
              "visual_suggestion": "Dibuja una nube sobre una montaña con lluvia que cae y un arroyo que baja hacia un lago.",
              "check_question": "¿Cuál es un ejemplo de precipitación?"
            },
            {
              "title": "El ciclo no tiene una sola partida",
              "bullets": [
                "El agua puede reunirse en ríos, lagos, océanos y otros lugares de la superficie.",
                "Desde allí, el calor puede iniciar otra evaporación y el viaje continúa.",
                "El ciclo no tiene un primer paso único; depende de dónde observes el agua.",
                "Si empezamos con lluvia sobre una colina, podemos seguirla hasta un arroyo, un lago y el aire."
              ],
              "notes": "Explica que el ciclo es continuo y que la secuencia depende del evento elegido para comenzar. Para el chequeo, una secuencia posible es lluvia, agua que corre hacia un lago, evaporación y formación de gotitas en una nube. Un error posible es memorizar una etapa como el único comienzo correcto.",
              "visual_suggestion": "Dibuja una colina, un arroyo, un lago y una nube, con flechas que conecten los lugares en un recorrido circular.",
              "check_question": "Si empezamos con lluvia sobre una colina, ¿qué recorrido podría seguir el agua?"
            },
            {
              "title": "Explica el viaje del agua",
              "bullets": [
                "Usa las palabras evaporación, condensación, precipitación y acumulación para explicar el recorrido.",
                "Une las etapas con flechas para mostrar hacia dónde se mueve el agua.",
                "Puedes empezar con un evento concreto, como una lluvia que llena un lago.",
                "Recuerda que el agua puede cambiar de lugar y de forma, pero continúa en movimiento."
              ],
              "notes": "Invita a cada estudiante a explicar el recorrido con palabras o con un dibujo rotulado. Para el chequeo, una respuesta posible es: el agua se reúne en un lago, se evapora con el calor, se enfría y forma gotitas en una nube, y luego cae como lluvia. Si alguien dibuja una línea recta que termina, pregúntale cómo podría continuar el recorrido.",
              "visual_suggestion": "Dibuja un lago, el sol, una nube y lluvia, dejando espacio para que el grupo agregue flechas y etiquetas.",
              "check_question": "¿Qué etapas mencionarías para explicar el recorrido del agua desde un lago hasta una nueva lluvia?"
            }
          ],
          "vocabulary": [
            {
              "term": "Evaporación",
              "definition": "Cambio en el que el agua líquida recibe calor y se vuelve vapor."
            },
            {
              "term": "Vapor de agua",
              "definition": "Agua en forma de gas que está en el aire y no se ve como las gotitas de una nube."
            },
            {
              "term": "Condensación",
              "definition": "Cambio en el que el vapor se enfría y forma gotitas de agua."
            },
            {
              "term": "Precipitación",
              "definition": "Agua que cae de las nubes, por ejemplo como lluvia, nieve o granizo."
            },
            {
              "term": "Acumulación",
              "definition": "Agua que se reúne en lugares como ríos, lagos y océanos."
            },
            {
              "term": "Ciclo del agua",
              "definition": "Recorrido continuo del agua entre la superficie de la Tierra y el aire."
            }
          ],
          "hook": "Después de una tarde soleada, un charco del patio se hizo más pequeño. ¿A dónde crees que fue el agua? Hoy vas a seguir su recorrido.",
          "activity": {
            "materials": [
              "Un vaso transparente",
              "Agua tibia del grifo, no caliente",
              "Un plato pequeño",
              "Un cubo de hielo",
              "Una hoja para registrar observaciones"
            ],
            "steps": [
              "Con ayuda de tu docente, vierte un poco de agua tibia en el vaso y anota cómo se ve.",
              "Coloca el plato sobre la boca del vaso, sin sellarlo, y espera unos minutos.",
              "Pon el cubo de hielo sobre el plato; no lo pongas dentro del vaso.",
              "Observa la parte de abajo del plato y registra si aparecen gotitas.",
              "Dibuja el recorrido: agua tibia, vapor que sube y gotitas que se forman al enfriarse."
            ],
            "support": "Trabaja con agua tibia preparada por el docente; no uses agua hirviendo. Si necesitas apoyo, completa las frases: «El calor ayuda a que el agua…» y «Al enfriarse, el vapor…». Puedes observar junto a un compañero y dictarle tu registro.",
            "extension": "Predice qué pasaría si el plato no tuviera hielo. Luego explica cómo se relaciona tu predicción con la formación de gotitas en una nube."
          },
          "exit_ticket": [
            {
              "prompt": "Una botella fría queda sobre la mesa y se forman gotitas por fuera. ¿De dónde vienen esas gotitas y qué cambio las formó?",
              "answer": "Vienen del vapor de agua del aire, que se enfrió al tocar la botella y formó gotitas por condensación."
            },
            {
              "prompt": "Si una laguna recibe más calor durante varios días, ¿qué podría pasar con parte de su agua? Explica por qué.",
              "answer": "Parte del agua podría evaporarse y subir al aire porque el calor ayuda a que el agua líquida se convierta en vapor."
            }
          ]
        }
      ],
      "worksheet": {
        "instructions": "Lee cada situación y responde. En las preguntas de opción, elige una respuesta. En las demás, escribe con tus palabras.",
        "questions": [
          {
            "kind": "choice",
            "prompt": "¿Cuál situación muestra agua que se reúne en la superficie terrestre?",
            "choices": [
              "El agua de lluvia llena una laguna.",
              "El vapor se enfría y forma gotitas.",
              "La lluvia cae desde una nube."
            ],
            "answer": "El agua de lluvia llena una laguna."
          },
          {
            "kind": "choice",
            "prompt": "Deja dos platos iguales con agua: uno al sol y otro a la sombra. ¿En cuál es más probable que el agua se evapore más rápido?",
            "choices": [
              "En el plato al sol, porque recibe más calor.",
              "En el plato a la sombra, porque recibe menos calor.",
              "En los dos platos, porque están en lugares distintos."
            ],
            "answer": "En el plato al sol, porque recibe más calor."
          },
          {
            "kind": "short",
            "prompt": "Empieza con este evento: la lluvia cae en una montaña. Describe dos lugares por los que podría pasar esa agua después.",
            "choices": [],
            "answer": "Respuesta modelo: el agua corre por la ladera hasta un arroyo y después llega a un río o a un lago. Acepta otros recorridos posibles y coherentes."
          },
          {
            "kind": "short",
            "prompt": "¿Por qué una nube puede producir lluvia? Explica con una idea sobre las gotitas de agua.",
            "choices": [],
            "answer": "Respuesta modelo: las gotitas de la nube pueden juntarse y, cuando pesan lo suficiente, caer como lluvia. Acepta una explicación que relacione la unión o el peso de las gotitas con su caída."
          },
          {
            "kind": "blank",
            "prompt": "Completa: el agua que cae de las nubes como lluvia, nieve o granizo se llama ___.",
            "choices": [],
            "answer": "precipitación"
          }
        ]
      },
      "quiz": {
        "instructions": "Lee cada pregunta con atención. Elige una opción en las preguntas de selección y escribe una respuesta breve en las demás.",
        "questions": [
          {
            "kind": "choice",
            "prompt": "¿Cuál situación muestra evaporación?",
            "choices": [
              "Un charco se hace más pequeño después de varias horas de sol.",
              "Se forman gotitas en la parte exterior de un vaso frío.",
              "La nieve cae de una nube hacia una montaña."
            ],
            "answer": "Un charco se hace más pequeño después de varias horas de sol."
          },
          {
            "kind": "choice",
            "prompt": "¿Cuál situación muestra condensación?",
            "choices": [
              "Se forman gotitas en la parte exterior de un vaso frío.",
              "Un charco se hace más pequeño después de varias horas de sol.",
              "La nieve cae de una nube hacia una montaña."
            ],
            "answer": "Se forman gotitas en la parte exterior de un vaso frío."
          },
          {
            "kind": "choice",
            "prompt": "¿Cuál situación muestra precipitación?",
            "choices": [
              "La nieve cae de una nube hacia una montaña.",
              "Se forman gotitas en la parte exterior de un vaso frío.",
              "Un charco se hace más pequeño después de varias horas de sol."
            ],
            "answer": "La nieve cae de una nube hacia una montaña."
          },
          {
            "kind": "short",
            "prompt": "Empieza con este evento: el sol calienta el agua del océano. Escribe qué cambio puede ocurrir después y qué puede formarse cuando el vapor se enfría.",
            "choices": [],
            "answer": "Respuesta modelo: parte del agua se evapora y se vuelve vapor; cuando el vapor se enfría, forma gotitas que pueden formar una nube."
          },
          {
            "kind": "short",
            "prompt": "¿Por qué decimos que el ciclo del agua es continuo? Responde con una idea sobre lo que puede pasar después de que el agua llega a un lago.",
            "choices": [],
            "answer": "Respuesta modelo: el agua del lago puede volver a evaporarse con el calor y continuar su recorrido. Acepta respuestas que indiquen que el agua sigue cambiando de lugar o de forma."
          }
        ]
      },
      "theme": "tide"
    }
  },
  "es/fractions": {
    "title": "Fracciones: partes iguales y comparaciones",
    "brief": {
      "type": "worksheet",
      "topic": "Fracciones: partes iguales y comparaciones",
      "subject": "Mathematics",
      "grade": "Grade 3",
      "language": "es",
      "source": "",
      "objective": ""
    },
    "content": {
      "title": "Fracciones: partes iguales y comparaciones",
      "theme": "iris",
      "worksheet": {
        "instructions": "Lee cada pregunta. Elige una respuesta, escribe una respuesta breve o completa el espacio.",
        "questions": [
          {
            "kind": "choice",
            "prompt": "Un sándwich entero se divide en 4 partes iguales. ¿Qué fracción representa una parte?",
            "choices": [
              "1/4",
              "1/3",
              "1/5"
            ],
            "answer": "1/4"
          },
          {
            "kind": "choice",
            "prompt": "Dos pasteles del mismo tamaño se dividen en 6 partes iguales cada uno. ¿Qué fracción es mayor: 4 partes de uno o 2 partes del otro?",
            "choices": [
              "4/6",
              "2/6",
              "Son iguales"
            ],
            "answer": "4/6"
          },
          {
            "kind": "short",
            "prompt": "Dibuja un círculo dividido en 3 partes iguales. Colorea 2 partes. Escribe la fracción coloreada.",
            "choices": [],
            "answer": "Un círculo con 3 partes iguales y 2 coloreadas. Fracción: 2/3."
          },
          {
            "kind": "short",
            "prompt": "Mía come 3 de las 8 rebanadas iguales de un pastel. ¿Qué fracción queda?",
            "choices": [],
            "answer": "5/8"
          },
          {
            "kind": "blank",
            "prompt": "Una tira se divide en 5 partes iguales. Si se colorean 2 partes, la fracción coloreada es ___.",
            "choices": [],
            "answer": "2/5"
          }
        ]
      }
    }
  },
  "es/world-war-i": {
    "title": "Primera Guerra Mundial: causas, acontecimientos y consecuencias",
    "brief": {
      "type": "quiz",
      "topic": "Primera Guerra Mundial: causas, acontecimientos y consecuencias",
      "subject": "History",
      "grade": "Grade 8",
      "language": "es",
      "source": "",
      "objective": ""
    },
    "content": {
      "title": "Primera Guerra Mundial: causas, acontecimientos y consecuencias",
      "theme": "clay",
      "quiz": {
        "instructions": "Responde las cinco preguntas. Selecciona una opción o utiliza hechos históricos concretos en las respuestas breves.",
        "questions": [
          {
            "kind": "choice",
            "prompt": "¿Qué acontecimiento desencadenó de forma inmediata la crisis de julio de 1914?",
            "choices": [
              "El asesinato del archiduque Francisco Fernando en Sarajevo",
              "La invasión alemana de Bélgica",
              "El hundimiento del Lusitania"
            ],
            "answer": "El asesinato del archiduque Francisco Fernando en Sarajevo"
          },
          {
            "kind": "choice",
            "prompt": "¿Qué ejemplo muestra cómo los compromisos entre aliados contribuyeron a extender la guerra en 1914?",
            "choices": [
              "Rusia se movilizó en apoyo de Serbia y Alemania le declaró la guerra",
              "Gran Bretaña entró en guerra tras la invasión alemana de Bélgica",
              "Estados Unidos entró en guerra tras reanudarse la guerra submarina sin restricciones"
            ],
            "answer": "Rusia se movilizó en apoyo de Serbia y Alemania le declaró la guerra"
          },
          {
            "kind": "choice",
            "prompt": "¿Qué acontecimiento contribuyó más directamente a que Estados Unidos declarara la guerra a Alemania en 1917?",
            "choices": [
              "Alemania reanudó la guerra submarina sin restricciones",
              "Alemania invadió Bélgica",
              "Austria-Hungría declaró la guerra a Serbia"
            ],
            "answer": "Alemania reanudó la guerra submarina sin restricciones"
          },
          {
            "kind": "short",
            "prompt": "Un estudiante afirma que el asesinato de Francisco Fernando fue la única causa de la guerra. Explica por qué es una explicación incompleta e identifica dos condiciones que ampliaron el conflicto.",
            "choices": [],
            "answer": "El asesinato fue el detonante inmediato. La planificación militar y las movilizaciones hicieron que los gobiernos temieran quedar en desventaja si esperaban. Las alianzas rivales y las tensiones entre potencias involucraron a más países."
          },
          {
            "kind": "short",
            "prompt": "El Tratado de Versalles impuso responsabilidades y reparaciones a Alemania. Explica cómo estas condiciones pudieron contribuir a la inestabilidad política posterior.",
            "choices": [],
            "answer": "Las condiciones alimentaron el resentimiento y facilitaron que líderes políticos ganaran apoyo al prometer revertirlas. El tratado fue uno de varios factores de los conflictos posteriores."
          }
        ]
      }
    }
  }
}
JSON
,true,512,JSON_THROW_ON_ERROR);
