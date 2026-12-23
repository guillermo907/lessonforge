<?php
$passage=<<<'STORY'
A drop called Pip rested on a lily pad. By noon the sun had warmed the pond. Pip became invisible water vapor and mixed with the air. This change is evaporation.

Higher up, the air was cooler. Pip turned back into a tiny liquid drop. This is condensation. Pip and a crowd of other drops formed a cloud above the hills.

The wind pushed the cloud across the valley. Pip joined other drops until the new drop was heavy enough to fall. Splash! Pip landed on a mossy stone. Rain is one kind of precipitation. Snow is another.

Pip trickled into a stream and followed it downhill to the pond. A frog leaped onto the lily pad just as Pip floated past. Where would the sun send Pip next?
STORY;
$items=[
    ['Where did Pip rest at the beginning of the story?','On a lily pad in a pond.'],
    ['What happened when the sun warmed Pip?','Pip evaporated and became invisible water vapor.'],
    ['How did cooling change the water vapor?','It condensed into a tiny liquid drop.'],
    ['Name two kinds of precipitation in the story.','Rain and snow.'],
    ['How did Pip get back to the pond?','Pip trickled into a stream that flowed downhill.'],
    ['What clue tells you that the cloud moved?','The wind pushed it across the valley.'],
    ['What does trickled mean here?','Flowed in a small, slow stream.'],
    ['Explain why Pip could take this trip again.','The sun can warm the pond and cause more evaporation.'],
    ['Imagine Pip landed in a garden. Describe another possible path.','Pip could soak into soil and be taken up by a plant.'],
    ['Draw the trip and label three changes or movements.','Include evaporation, condensation and precipitation.']
];
$questions=[];
foreach($items as [$prompt,$answer]) {
    $questions[]=['kind'=>'short','prompt'=>$prompt,'answer'=>$answer,'choices'=>[],'task_items'=>[],'task_targets'=>[]];
}
return ['title'=>'Pip and the Cloud Above the Pond','alignment'=>[],
    'worksheet'=>['instructions'=>$passage,'questions'=>$questions]];
