document.addEventListener('DOMContentLoaded',()=>{
 document.querySelectorAll('[data-password]').forEach(b=>b.addEventListener('click',()=>{const i=b.parentElement.querySelector('input');i.type=i.type==='password'?'text':'password';b.setAttribute('aria-label',i.type==='password'?'Show password':'Hide password');}));
 document.querySelectorAll('[data-menu]').forEach(b=>b.addEventListener('click',()=>{const el=document.getElementById(b.dataset.menu);if(el.id==='sidebar'){el.classList.toggle('mobile-open');b.setAttribute('aria-expanded',String(el.classList.contains('mobile-open')));}else{el.hidden=!el.hidden;b.setAttribute('aria-expanded',String(!el.hidden));}}));
 const select=document.getElementById('account-type');if(select){const enrollmentForm=document.getElementById('profile-enrollment-form');const update=()=>{document.querySelectorAll('[data-account]').forEach(el=>{el.hidden=el.dataset.account!==select.value;el.querySelectorAll('input,select').forEach(i=>{i.disabled=el.hidden;});});if(enrollmentForm)enrollmentForm.required=select.value==='student'&&enrollmentForm.dataset.enrollmentPresent!=='true';};select.addEventListener('change',update);update();}
 const profileCourse = document.getElementById('profile-course');
 if (profileCourse) {
  const otherCourse = document.getElementById('profile-other-course');
  const otherCourseInput = otherCourse.querySelector('input');
  const updateOtherCourse = () => {
   const showOther = select.value === 'student' && profileCourse.value === '__other__';
   otherCourse.hidden = !showOther;
   otherCourseInput.disabled = !showOther;
   otherCourseInput.required = showOther;
  };
  profileCourse.addEventListener('change', updateOtherCourse);
  select.addEventListener('change', updateOtherCourse);
  updateOtherCourse();
 }
 document.querySelectorAll('input[data-uppercase],textarea[data-uppercase]').forEach(input=>{
  const normalize=()=>{
   const start=input.selectionStart;
   input.value=input.value.toUpperCase();
   if(start!==null&&document.activeElement===input)input.setSelectionRange(start,start);
  };
  input.addEventListener('input',normalize);
  normalize();
 });
 document.querySelectorAll('[data-post-image-input]').forEach(input=>{
  const preview=input.closest('form')?.querySelector('[data-post-image-preview]');
  if(!preview)return;
  input.addEventListener('change',()=>{
   preview.replaceChildren();
   const file=input.files?.[0];
   if(!file){preview.hidden=true;return;}
   const image=new Image();
   image.alt='Selected update image preview';
   image.src=URL.createObjectURL(file);
   image.onload=()=>URL.revokeObjectURL(image.src);
   preview.append(image);preview.hidden=false;
  });
 });
 document.querySelectorAll('[data-tab]').forEach(b=>b.addEventListener('click',()=>{document.querySelectorAll('[data-tab]').forEach(x=>x.classList.toggle('active',x===b));document.querySelectorAll('[data-tab-panel]').forEach(x=>x.hidden=x.dataset.tabPanel!==b.dataset.tab);}));
 document.querySelectorAll('form[data-confirm]').forEach(f=>f.addEventListener('submit',e=>{if(!confirm(f.dataset.confirm))e.preventDefault();}));
 document.querySelectorAll('form').forEach(form => form.addEventListener('submit', event => {
  const button = event.submitter;
  if (!button) return;
  setTimeout(() => {
   if (event.defaultPrevented || !form.checkValidity()) return;
   button.dataset.original = button.textContent;
   button.disabled = true;
   button.textContent = 'Please wait…';
  });
 }));
});

window.addEventListener('pageshow', () => {
 document.querySelectorAll('button[data-original]').forEach(button => {
  button.textContent = button.dataset.original;
  delete button.dataset.original;
  button.disabled = false;
 });
});

document.addEventListener('DOMContentLoaded', () => {
 document.querySelectorAll('form[data-attendance-window], form[data-attendance-location]').forEach(form => {
  const button = form.querySelector('button[type="submit"]');
  const before = form.querySelector('[data-before-window]');
  const after = form.querySelector('[data-after-window]');
  const loadedAt = performance.now();
  const start = Number(form.dataset.start);
  const end = Number(form.dataset.end);
  const hasWindow = form.hasAttribute('data-attendance-window');
  const serverNow = () => Number(form.dataset.serverTime) + (performance.now() - loadedAt) / 1000;
  const outsideWindow = () => hasWindow && (serverNow() < start || serverNow() > end);
  let locating = false;

  function update() {
   if (hasWindow) {
    before.hidden = serverNow() >= start;
    after.hidden = serverNow() <= end;
   }
   button.disabled = locating || outsideWindow() || 'original' in button.dataset;
  }

  function tick() {
   update();
   if (hasWindow && serverNow() <= end) setTimeout(tick, 1000);
  }

  if (form.hasAttribute('data-attendance-location')) {
   const status = form.querySelector('[data-location-status]');
   const photo = form.elements.photo;
   let locationReady = false;
   function showStatus(message) {
    status.textContent = message;
    status.hidden = false;
   }

   form.addEventListener('submit', event => {
    if (locationReady) {
     locationReady = false;
     return;
    }
    event.preventDefault();
    if (locating || outsideWindow() || !photo.files.length) return;
    if (!navigator.geolocation || !window.isSecureContext) {
     showStatus('Location is unavailable. Open the secure portal in a browser that supports location.');
     return;
    }
    locating = true;
    update();
    showStatus('Getting your attendance location…');
    navigator.geolocation.getCurrentPosition(({coords}) => {
     locating = false;
     update();
     if (button.disabled) {
      showStatus('The attendance window closed before your location was ready.');
      return;
     }
     if (!photo.files.length || !form.reportValidity()) {
      showStatus('Add a proof photo before submitting attendance.');
      return;
     }
     form.elements.latitude.value = coords.latitude;
     form.elements.longitude.value = coords.longitude;
     form.elements.location_accuracy.value = coords.accuracy;
     showStatus('Location received. Saving attendance…');
     locating = true;
     update();
     (async () => {
      try {
       if (typeof window.iServeWatermarkPhoto === 'function') {
        await window.iServeWatermarkPhoto(photo, {
         title: form.dataset.watermarkTitle || 'ATTENDANCE',
         name: form.dataset.watermarkName,
         studentId: form.dataset.watermarkStudentId,
         latitude: coords.latitude,
         longitude: coords.longitude,
         accuracy: coords.accuracy,
        });
       }
       showStatus('Location received. Saving attendance...');
       locating = false;
       update();
       locationReady = true;
       form.requestSubmit(button);
      } catch {
       locating = false;
       update();
       showStatus('The attendance watermark could not be applied. Choose or capture the photo again.');
      }
     })();
    }, error => {
     locating = false;
     update();
     showStatus(error.code === 1
      ? 'Location access was denied. Allow it in your browser and try again.'
      : 'Your location could not be read. Turn on location services and try again.');
    }, {enableHighAccuracy: true, timeout: 15000, maximumAge: 0});
   });
  }

  tick();
 });
});

document.addEventListener('DOMContentLoaded',()=>{
 document.querySelectorAll('[data-transaction-wizard]').forEach(form=>{
  let step=Number(form.dataset.wizardStart ?? 0); const groups=[...form.querySelectorAll('[data-form-step]')];
  const affidavit = form.querySelector('[data-affidavit-reasons]');
  if (affidavit) {
   const reason = form.elements.namedItem('details[replacement_reason]');
   const affidavitReasons = affidavit.dataset.affidavitReasons.split(',');
   const marker = form.querySelector('[data-affidavit-mark]');
   const updateAffidavitRequirement = () => {
    const required = affidavitReasons.includes(reason.value);
    affidavit.required = required;
    if (marker) marker.hidden = !required;
   };
   reason.addEventListener('change', updateAffidavitRequirement);
   updateAffidavitRequirement();
  }
  const otherComplaint = form.querySelector('[data-other-complaint]');
  if (otherComplaint) {
   const complaintType = form.elements.namedItem('details[complaint_type]');
   const customType = otherComplaint.querySelector('input');
   const updateComplaintType = () => {
    const showCustomType = complaintType.value === 'Other';
    otherComplaint.hidden = !showCustomType;
    customType.required = showCustomType;
    customType.disabled = !showCustomType;
   };
   complaintType.addEventListener('change', updateComplaintType);
   updateComplaintType();
  }
  const next=form.querySelector('[data-wizard-next]'),back=form.querySelector('[data-wizard-back]');
  const show=()=>{groups.forEach(el=>{el.hidden=Number(el.dataset.formStep)!==step;});next.hidden=step!==0;back.hidden=step!==1;form.closest('.blue-card').querySelectorAll('.steps span').forEach((el,i)=>el.classList.toggle('active',i===step));};
  next.addEventListener('click',()=>{const invalid=[...form.querySelectorAll('[data-form-step="0"] input,[data-form-step="0"] select')].find(el=>!el.checkValidity());if(invalid){invalid.reportValidity();return;}step=1;show();});
  back.addEventListener('click',()=>{step=0;show();});
  form.addEventListener('invalid',event=>{const group=event.target.closest('[data-form-step]');if(group){step=Number(group.dataset.formStep);show();}},true);
  show();
 });
});
