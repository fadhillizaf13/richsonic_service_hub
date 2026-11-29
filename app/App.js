import React,{useEffect,useState} from 'react';
import {View,Text,TextInput,ScrollView,TouchableOpacity,Alert,ActivityIndicator,StatusBar,Linking,Image} from 'react-native';
import * as SecureStore from 'expo-secure-store';
import * as Location from 'expo-location';
import * as ImagePicker from 'expo-image-picker';
import {Ionicons} from '@expo/vector-icons';
import {API_URL} from './config';



const NAVY='#0B1930',TEAL='#08B89D',BG='#F3F6FA',MUTED='#66758C';

const categories=[
                    'LED TV',
                    'Sound Bar',
                    'Audio System',
                    'Party Speaker',
                    'Kettle',
                    'Rice Cooker',
                    'Gas Cooker',
                    'Oven',
                    'Air Fryer',
                    'Toaster & Grill Maker',
                    'A/C',
                    'Fan',
                    'Torch',
                    'Blender',
                    'Hand Mixer',
                    'Clock',
                    'Other'
                ];


const warranties=['Valid Warranty','No Warranty','Stock Repair'];


const statuses=[
                    'Pending',
                    'Approved',
                    'Pickup Scheduled',
                    'Collected',
                    'Diagnosing',
                    'Waiting Parts',
                    'Repairing',
                    'Ready for Return',
                    'Completed',
                    'Rejected'
                ];

const fieldStyle={
                    borderWidth:1,
                    borderColor:'#DCE3ED',
                    borderRadius:12,
                    padding:13,
                    backgroundColor:'#fff',
                    color:NAVY,
                    marginTop:6,
                    marginBottom:12,
                    fontSize:15
                };
const card=
                {
                    backgroundColor:'#fff',
                    borderRadius:18,
                    padding:18,
                    marginBottom:12,
                    borderWidth:1,
                    borderColor:'#E8EDF4'
                };

function Button({title,onPress,secondary=false,disabled=false}){return <TouchableOpacity disabled={disabled} onPress={onPress} style={{backgroundColor:secondary?'#E9F9F5':TEAL,padding:15,borderRadius:12,alignItems:'center',marginVertical:6,opacity:disabled?.5:1}}><Text style={{fontWeight:'800',color:secondary?'#067F70':'#fff'}}>{title}</Text></TouchableOpacity>}
function Field({label,value,onChangeText,multiline=false,secureTextEntry=false,keyboardType='default',placeholder=''}){return <View><Text style={{fontSize:13,fontWeight:'700',color:NAVY}}>{label}</Text><TextInput placeholder={placeholder||label} placeholderTextColor='#95A0AF' value={value} onChangeText={onChangeText} multiline={multiline} secureTextEntry={secureTextEntry} keyboardType={keyboardType} autoCapitalize={keyboardType==='email-address'?'none':'sentences'} style={[fieldStyle,multiline&&{height:100,textAlignVertical:'top'}]}/></View>}
function PickerChips({label,values,value,onChange}){return <View style={{marginBottom:14}}><Text style={{fontSize:13,fontWeight:'700',color:NAVY,marginBottom:9}}>{label}</Text><View style={{flexDirection:'row',flexWrap:'wrap',gap:7}}>{values.map(v=><TouchableOpacity key={v} onPress={()=>onChange(v)} style={{paddingVertical:9,paddingHorizontal:12,borderRadius:20,backgroundColor:value===v?NAVY:'#E9EEF5'}}><Text style={{fontSize:12,color:value===v?'#fff':NAVY,fontWeight:'700'}}>{v}</Text></TouchableOpacity>)}</View></View>}
function Section({children}){return <View style={card}>{children}</View>}
function Label({children}){return <Text style={{fontSize:21,fontWeight:'900',color:NAVY,marginBottom:14}}>{children}</Text>}
export default function App(){
 const [token,setToken]=useState(null),[user,setUser]=useState(null),[busy,setBusy]=useState(false),[screen,setScreen]=useState('home'),[register,setRegister]=useState(false),[authForm,setAuthForm]=useState({full_name:'',email:'',password:''}),[jobs,setJobs]=useState([]),[selected,setSelected]=useState(null),[detail,setDetail]=useState(null);
 const empty=()=>({category:'LED TV',product_name:'',serial_number:'',warranty:'Valid Warranty',description:'',customer_name:user?.full_name||'',phone:'',address:'',latitude:null,longitude:null});
 const [form,setForm]=useState(empty()),[photoUris,setPhotoUris]=useState([]),[status,setStatus]=useState('Pending'),[technician,setTechnician]=useState(''),[note,setNote]=useState('');
 async function request(action,method='GET',body=null,extra=''){
  const url=API_URL+'?action='+action+extra;
  const headers={};if(token)headers.Authorization='Bearer '+token;if(body!==null)headers['Content-Type']='application/json';
  const res=await fetch(url,{method,headers,body:body!==null?JSON.stringify(body):undefined});
  const text=await res.text();let data;try{data=JSON.parse(text)}catch{throw Error('Invalid API response. Check URL and PHP server. '+text.slice(0,100))}
  if(!res.ok)throw Error(data.error||'Request failed');return data;
 }
 async function restore(){try{const t=await SecureStore.getItemAsync('richsonic_token');if(!t)return;const r=await fetch(API_URL+'?action=me',{headers:{Authorization:'Bearer '+t}});if(!r.ok)throw Error('expired');const d=await r.json();setToken(t);setUser(d.user)}catch{await SecureStore.deleteItemAsync('richsonic_token')}}
 useEffect(()=>{restore()},[]);
 useEffect(()=>{if(token)loadJobs()},[token]);
 async function loadJobs(){try{const d=await request('jobs');setJobs(d.jobs)}catch(e){Alert.alert('Loading error',e.message)}}
 async function submitAuth(){setBusy(true);try{if(register){await request('register','POST',authForm);Alert.alert('Account created','Please log in.');setRegister(false)}else{const d=await request('login','POST',authForm);await SecureStore.setItemAsync('richsonic_token',d.token);setToken(d.token);setUser(d.user);setScreen('home')}}catch(e){Alert.alert('Login error',e.message)}finally{setBusy(false)}}
 async function logout(){try{await request('logout','POST',{})}catch{}await SecureStore.deleteItemAsync('richsonic_token');setToken(null);setUser(null);setJobs([]);setScreen('home')}
 async function locate(){try{const p=await Location.requestForegroundPermissionsAsync();if(p.status!=='granted')return Alert.alert('Location','Permission denied. You can enter an address manually.');const loc=await Location.getCurrentPositionAsync({accuracy:Location.Accuracy.Balanced});setForm(f=>({...f,latitude:loc.coords.latitude,longitude:loc.coords.longitude}));Alert.alert('Location saved','Pickup coordinates added to your request.')}catch(e){Alert.alert('Location error',e.message)}}
 async function choosePhoto(){try{const p=await ImagePicker.requestMediaLibraryPermissionsAsync();if(!p.granted)return Alert.alert('Permission required','Allow access to photos');const r=await ImagePicker.launchImageLibraryAsync({mediaTypes:['images'],allowsEditing:false,quality:.6});if(!r.canceled&&r.assets?.[0])setPhotoUris(a=>a.length<5?[...a,r.assets[0].uri]:a)}catch(e){Alert.alert('Photo error',e.message)}}
 async function uploadPhoto(id,uri){const data=new FormData();data.append('job_id',String(id));data.append('photo',{uri,name:'fault.jpg',type:'image/jpeg'});const r=await fetch(API_URL+'?action=upload',{method:'POST',headers:{Authorization:'Bearer '+token},body:data});const d=await r.json();if(!r.ok)throw Error(d.error||'Upload failed')}
 async function createJob(){setBusy(true);try{const d=await request('create_job','POST',form);let failed=0;for(const uri of photoUris){try{await uploadPhoto(d.id,uri)}catch{failed++}}Alert.alert('Request submitted',`Job #${d.id} created.${failed?' '+failed+' photo(s) failed to upload.':''}`);setForm(empty());setPhotoUris([]);setScreen('home');loadJobs()}catch(e){Alert.alert('Submission error',e.message)}finally{setBusy(false)}}
 async function openJob(j){setSelected(j);setStatus(j.status);setTechnician(j.technician||'');setNote(j.admin_note||'');setScreen('detail');try{const d=await request('job','GET',null,'&id='+j.id);setDetail(d.job)}catch(e){Alert.alert('Error',e.message)}}
 async function updateJob(){setBusy(true);try{await request('update_job','POST',{id:selected.id,status,technician,admin_note:note});Alert.alert('Saved','Job updated');await loadJobs();const d=await request('job','GET',null,'&id='+selected.id);setDetail(d.job)}catch(e){Alert.alert('Error',e.message)}finally{setBusy(false)}}
 const wrap=(content)=><View style={{flex:1,backgroundColor:BG}}><StatusBar barStyle='light-content' backgroundColor={NAVY}/><View style={{backgroundColor:NAVY,paddingTop:48,paddingHorizontal:22,paddingBottom:23}}><Text style={{color:'#76E6D3',fontSize:12,fontWeight:'800',letterSpacing:3}}>RICHSONIC</Text><Text style={{color:'#fff',fontSize:25,fontWeight:'900'}}>ServiceHub</Text><Text style={{color:'#A9BED5',fontSize:12}}>Service & warranty management</Text></View>{content}</View>;
 if(!user)return wrap(<ScrollView contentContainerStyle={{padding:22,paddingTop:45}}><Section><Label>{register?'Create your account':'Welcome back'}</Label><Text style={{color:MUTED,marginBottom:20}}>Manage your product service requests securely.</Text>{register&&<Field label='Full name' value={authForm.full_name} onChangeText={v=>setAuthForm(f=>({...f,full_name:v}))}/>}<Field label='Email address' keyboardType='email-address' value={authForm.email} onChangeText={v=>setAuthForm(f=>({...f,email:v}))}/><Field label='Password (10+ characters)' secureTextEntry value={authForm.password} onChangeText={v=>setAuthForm(f=>({...f,password:v}))}/><Button disabled={busy} title={busy?'Please wait...':register?'Create account':'Sign in'} onPress={submitAuth}/><Button secondary title={register?'Already registered? Sign in':'New here? Create account'} onPress={()=>setRegister(!register)}/></Section></ScrollView>);
 const header=<View style={{flexDirection:'row',justifyContent:'space-between',alignItems:'center',marginBottom:18}}><View><Text style={{color:MUTED,fontSize:12}}>Signed in as {user.role.toUpperCase()}</Text><Text style={{fontWeight:'900',color:NAVY,fontSize:21}}>{user.full_name}</Text></View><TouchableOpacity onPress={logout}><Ionicons name='log-out-outline' color={NAVY} size={27}/></TouchableOpacity></View>;
 const jobList=<>{jobs.length===0&&<Text style={{color:MUTED}}>No repair requests yet.</Text>}{jobs.map(j=><TouchableOpacity key={j.id} onPress={()=>openJob(j)} style={card}><View style={{flexDirection:'row',justifyContent:'space-between'}}><Text style={{fontSize:12,color:TEAL,fontWeight:'900'}}>JOB #{j.id}</Text><Text style={{fontSize:12,color:'#4B6480',fontWeight:'800'}}>{j.status}</Text></View><Text style={{fontSize:17,fontWeight:'900',color:NAVY,marginTop:8}}>{j.product_name}</Text><Text style={{color:MUTED,marginTop:5}}>{j.category}  •  {j.warranty}</Text><Text style={{color:MUTED,marginTop:5}}>{j.customer_name}  •  {j.created_at}</Text></TouchableOpacity>)}</>;
 let content;
 if(screen==='home')content=<ScrollView contentContainerStyle={{padding:20,paddingBottom:80}}>{header}<Section><Text style={{color:MUTED,fontWeight:'700'}}>TOTAL SERVICE REQUESTS</Text><Text style={{fontSize:40,fontWeight:'900',color:NAVY}}>{jobs.length}</Text><Text style={{color:MUTED}}>Pending: {jobs.filter(j=>j.status==='Pending').length}   •   Completed: {jobs.filter(j=>j.status==='Completed').length}</Text></Section><View style={{flexDirection:'row',gap:8,marginBottom:12}}><View style={{flex:1}}><Button title='+ New Request' onPress={()=>{setForm(empty());setPhotoUris([]);setScreen('new')}}/></View><View style={{flex:1}}><Button secondary title='Refresh' onPress={loadJobs}/></View></View><Label>{user.role==='admin'?'All Repair Jobs':'My Repair Jobs'}</Label>{jobList}</ScrollView>;
 if(screen==='new')content=<ScrollView contentContainerStyle={{padding:20,paddingBottom:90}}><Button secondary title='← Back to dashboard' onPress={()=>setScreen('home')}/><Label>Report a Damaged Product</Label><Section><PickerChips label='Product category' values={categories} value={form.category} onChange={v=>setForm(f=>({...f,category:v}))}/><Field label='Product / model' value={form.product_name} onChangeText={v=>setForm(f=>({...f,product_name:v}))}/><Field label='Serial number (optional)' value={form.serial_number} onChangeText={v=>setForm(f=>({...f,serial_number:v}))}/><PickerChips label='Warranty type' values={warranties} value={form.warranty} onChange={v=>setForm(f=>({...f,warranty:v}))}/><Field label='Describe the fault' multiline value={form.description} onChangeText={v=>setForm(f=>({...f,description:v}))}/></Section><Section><Label>Pickup information</Label><Field label='Customer name' value={form.customer_name} onChangeText={v=>setForm(f=>({...f,customer_name:v}))}/><Field label='Phone number' keyboardType='phone-pad' value={form.phone} onChangeText={v=>setForm(f=>({...f,phone:v}))}/><Field label='Full pickup address' multiline value={form.address} onChangeText={v=>setForm(f=>({...f,address:v}))}/><Button secondary title={form.latitude?'✓ GPS Location Added':'Add Current GPS Location'} onPress={locate}/></Section><Section><Label>Damage photos</Label><Text style={{color:MUTED,marginBottom:8}}>Optional: up to 5 photos, maximum 5MB each</Text><Button secondary title={'Choose Photo ('+photoUris.length+'/5)'} onPress={choosePhoto}/><View style={{flexDirection:'row',flexWrap:'wrap',gap:8}}>{photoUris.map((uri,i)=><Image key={i} source={{uri}} style={{width:74,height:74,borderRadius:8}}/>)}</View></Section><Button disabled={busy} title={busy?'Submitting...':'Submit Repair Request'} onPress={createJob}/></ScrollView>;
 if(screen==='detail'){const j=detail?.id===selected?.id?detail:selected;content=<ScrollView contentContainerStyle={{padding:20,paddingBottom:90}}><Button secondary title='← Back to dashboard' onPress={()=>{setScreen('home');setDetail(null)}}/><Label>Job #{j.id}</Label><Section><Text style={{fontSize:22,fontWeight:'900',color:NAVY}}>{j.product_name}</Text><Text style={{color:TEAL,fontWeight:'800',marginVertical:8}}>{j.status}</Text>{[['Category',j.category],['Warranty',j.warranty],['Serial',j.serial_number],['Fault',j.description],['Customer',j.customer_name],['Phone',j.phone],['Address',j.address],['Technician',j.technician],['Admin note',j.admin_note]].map(([k,v])=><View key={k} style={{marginVertical:6}}><Text style={{color:MUTED,fontSize:12}}>{k}</Text><Text style={{color:NAVY,fontWeight:'600'}}>{v||'—'}</Text></View>)}{j.latitude&&j.longitude&&<Button secondary title='Open pickup location in Maps' onPress={()=>Linking.openURL('https://www.google.com/maps/search/?api=1&query='+j.latitude+','+j.longitude)}/>}</Section>{user.role==='admin'&&<Section><Label>Admin controls</Label><PickerChips label='Job status' values={statuses} value={status} onChange={setStatus}/><Field label='Assigned technician' value={technician} onChangeText={setTechnician}/><Field label='Internal / customer update note' multiline value={note} onChangeText={setNote}/><Button disabled={busy} title={busy?'Saving...':'Save Job Update'} onPress={updateJob}/></Section>}<Section><Label>Activity timeline</Label>{(j.events||[]).map(e=><View key={e.id} style={{paddingVertical:9,borderBottomWidth:1,borderColor:'#E8EDF4'}}><Text style={{color:NAVY,fontWeight:'800'}}>{e.status}</Text><Text style={{color:MUTED}}>{e.note||''}</Text><Text style={{color:MUTED,fontSize:11}}>{e.created_at}</Text></View>)}</Section><Section><Label>Attached photos</Label><Text style={{color:MUTED}}>{(j.photos||[]).length} photo(s) uploaded. Files are protected by authenticated API access.</Text></Section></ScrollView>}
 return wrap(content);
}
