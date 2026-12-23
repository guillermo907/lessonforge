<?php
// Typed responses for the default quiz setup in two more saved topics.
return [
'es/water'=>[
 'choice'=>[
  ['prompt'=>'¿Qué fuente de energía impulsa la evaporación natural?','options'=>['El Sol','La Luna','La sal del mar','Las sombras'],'correct_index'=>0],
  ['prompt'=>'¿Dónde puede acumularse el agua de lluvia?','options'=>['En un lago','En una llama','En una nube seca','En una roca sin poros'],'correct_index'=>0]
 ],
 'multi'=>[['prompt'=>'Selecciona dos formas de precipitación.','options'=>['Lluvia','Nieve','Luz solar','Vapor que sube'],'correct_indices'=>[0,1]]],
 'tf'=>[['prompt'=>'El vapor de agua puede enfriarse y formar gotas.','is_true'=>true,'explanation'=>'La condensación transforma vapor en agua líquida.']],
 'blank'=>[['prompt'=>'El cambio del agua líquida a vapor se llama ___.','solution'=>'evaporación']],
 'match'=>[['prompt'=>'Relaciona cada cambio con su descripción.','pairs'=>[['item'=>'Evaporación','target'=>'Líquido a gas'],['item'=>'Condensación','target'=>'Gas a líquido']]]],
 'order'=>[['prompt'=>'Ordena un recorrido desde un charco hasta la lluvia.','ordered_steps'=>['El Sol calienta el charco','El agua se evapora','Se forman gotas en una nube','Cae la lluvia']]],
 'sort'=>[['prompt'=>'Clasifica según el estado del agua.','pairs'=>[['item'=>'Un cubo de hielo','target'=>'Sólido'],['item'=>'Nieve','target'=>'Sólido'],['item'=>'Agua de un lago','target'=>'Líquido']]]],
 'label'=>[['prompt'=>'Identifica las partes de un dibujo del ciclo del agua.','pairs'=>[['item'=>'Flechas hacia arriba','target'=>'Evaporación'],['item'=>'Gotas hacia abajo','target'=>'Precipitación'],['item'=>'Río','target'=>'Escurrimiento']]]],
 'image_match'=>[['prompt'=>'Relaciona las imágenes con los procesos.','pairs'=>[['item'=>'editorialevaporation','target'=>'Evaporación'],['item'=>'editorialcondensation','target'=>'Condensación'],['item'=>'editorialrain','target'=>'Precipitación']]]],
 'poll'=>[['prompt'=>'¿Qué investigarías primero?','options'=>['Un charco','Una nube','Un vaso frío','Un río']]],
 'short'=>[['prompt'=>'¿Por qué puede repetirse el ciclo del agua?','solution'=>'El Sol sigue calentando el agua y la gravedad la devuelve al suelo.']]
],
'en/egypt'=>[
 'choice'=>[
  ['prompt'=>'Which river supported agriculture in ancient Egypt?','options'=>['Nile','Tigris','Euphrates','Indus'],'correct_index'=>0],
  ['prompt'=>'What did many Egyptian scribes record?','options'=>['Accounts and written messages','Weather on Mars','Electricity bills','Printed newspapers'],'correct_index'=>0],
  ['prompt'=>'What material did Egyptians use to make writing sheets?','options'=>['Papyrus','Plastic','Concrete','Steel'],'correct_index'=>0]
 ],
 'multi'=>[['prompt'=>'Choose two ways the Nile helped people.','options'=>['Supplied water','Supported farming','Created electricity grids','Supplied petrol cars'],'correct_indices'=>[0,1]]],
 'tf'=>[['prompt'=>'Many pyramids served as tombs for rulers.','is_true'=>true,'explanation'=>'Pyramids were built as royal burial monuments.']],
 'blank'=>[['prompt'=>'The plant used to make Egyptian writing sheets was ___.','solution'=>'papyrus']],
 'match'=>[['prompt'=>'Match each role to its work.','pairs'=>[['item'=>'Scribe','target'=>'Records information'],['item'=>'Farmer','target'=>'Grows crops'],['item'=>'Sailor','target'=>'Travels by boat']]]],
 'order'=>[['prompt'=>'Order one farming season after the Nile floods.','ordered_steps'=>['Water covers fields','Floodwater recedes','Farmers plant crops','Farmers harvest crops']]],
 'sort'=>[['prompt'=>'Group these features by natural or human-made.','pairs'=>[['item'=>'Nile River','target'=>'Natural'],['item'=>'Desert','target'=>'Natural'],['item'=>'Pyramid','target'=>'Human-made'],['item'=>'Boat','target'=>'Human-made']]]],
 'label'=>[['prompt'=>'Label three features in an Egyptian landscape.','pairs'=>[['item'=>'Long river','target'=>'Nile'],['item'=>'Triangular monument','target'=>'Pyramid'],['item'=>'Dry sandy land','target'=>'Desert']]]],
 'image_match'=>[['prompt'=>'Which illustration shows Egypt, and which shows another ancient civilization?','pairs'=>[['item'=>'showcaseegypt','target'=>'Ancient Egypt'],['item'=>'editorialhistory','target'=>'Ancient Greece']]]],
 'poll'=>[['prompt'=>'Which Egyptian topic would you explore next?','options'=>['Farming','Writing','Architecture','River travel']]],
 'short'=>[['prompt'=>'Why did many people settle close to the Nile?','solution'=>'It provided water, fertile soil for farming and a route for travel.']]
]];
