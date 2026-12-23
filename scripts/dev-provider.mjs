import {createServer} from 'node:http';
import {execFileSync} from 'node:child_process';
import {readFileSync} from 'node:fs';
import {fileURLToPath} from 'node:url';

const root=fileURLToPath(new URL('../',import.meta.url));
const wait=ms=>new Promise(resolve=>setTimeout(resolve,ms));

export async function startFixtureProvider() {
  const server=createServer(async (request,response)=>{
    try {
      if(request.method!=='POST') {response.writeHead(405).end();return;}
      let body='';
      for await(const chunk of request) {
        body+=chunk;
        if(body.length>1000000) {response.writeHead(413).end();return;}
      }
      if(request.url==='/images/generations') {
        const picture=readFileSync(root+'assets/lesson-art/cloud.jpg').toString('base64');
        response.writeHead(200,{'Content-Type':'application/json'}).end(JSON.stringify({data:[{b64_json:picture}]}));
        return;
      }
      if(request.url==='/audio/speech') {
        // A short synthetic tone lets the player and byte-range endpoints be
        // tested without claiming to synthesize the supplied text.
        const samples=8000, wav=Buffer.alloc(44+samples*2);
        wav.write('RIFF');wav.writeUInt32LE(wav.length-8,4);wav.write('WAVEfmt ',8);
        wav.writeUInt32LE(16,16);wav.writeUInt16LE(1,20);wav.writeUInt16LE(1,22);
        wav.writeUInt32LE(8000,24);wav.writeUInt32LE(16000,28);wav.writeUInt16LE(2,32);
        wav.writeUInt16LE(16,34);wav.write('data',36);wav.writeUInt32LE(samples*2,40);
        for(let i=0;i<samples;i++) wav.writeInt16LE(Math.round(3000*Math.sin(i*2*Math.PI*440/8000)),44+i*2);
        response.writeHead(200,{'Content-Type':'audio/wav'}).end(wav);return;
      }
      if(request.url!=='/chat/completions') {response.writeHead(404).end();return;}
      const input=JSON.parse(body);
      const result=JSON.parse(execFileSync('php',[root+'scripts/dev-provider.php'],{input:body,encoding:'utf8',stdio:['pipe','pipe','pipe']}));
      if(!input.stream) {
        response.writeHead(200,{'Content-Type':'application/json'}).end(JSON.stringify(result));return;
      }
      response.writeHead(200,{'Content-Type':'text/event-stream'});
      const send=item=>response.write('data: '+JSON.stringify(item)+'\n\n');
      const content=Array.from(result.choices[0].message.content);
      for(let i=0;i<content.length;i+=250) {
        send({choices:[{delta:{content:content.slice(i,i+250).join('')}}]});
        await wait(5);
      }
      send({choices:[{finish_reason:'stop'}]});
      send({choices:[],usage:result.usage});
      response.end('data: [DONE]\n\n');
    } catch(error) {
      if(!response.headersSent) response.writeHead(404,{'Content-Type':'application/json'});
      response.end(JSON.stringify({error:{code:'local_fixture_missing'}}));
    }
  });
  await new Promise((resolve,reject)=>{
    server.once('error',reject);
    server.listen(0,'127.0.0.1',resolve);
  });
  return {server,baseURL:'http://127.0.0.1:'+server.address().port};
}
