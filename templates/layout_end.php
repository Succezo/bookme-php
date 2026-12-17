    </main>
  </div>
</div>
<script>
function updateTopbarClock(){document.getElementById('topbarClock').textContent=new Date().toLocaleString([],{hour:'2-digit',minute:'2-digit',month:'short',day:'numeric'})}
setInterval(updateTopbarClock,1000);updateTopbarClock();
function closeModal(id){document.getElementById(id).classList.add('hidden')}
</script>
</body></html>
