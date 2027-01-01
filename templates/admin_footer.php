    <script src="//unpkg.com/lucide@0.474.0"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (typeof lucide !== 'undefined') lucide.createIcons();
        });
    </script>
<script>document.querySelectorAll('a[href*="delete"]').forEach(function(a){var oc=a.getAttribute('onclick');a.removeAttribute('onclick');a.addEventListener('click',function(e){e.preventDefault();if(oc&&eval(oc)===false)return;if(!oc&&!confirm('Delete?'))return;var u=new URL(a.href,location.href);var f=document.createElement('form');f.method='post';f.action=u.pathname;u.searchParams.forEach(function(v,k){var i=document.createElement('input');i.type='hidden';i.name=k;i.value=v;f.appendChild(i);});var c=document.createElement('input');c.type='hidden';c.name='csrf_token';c.value='<?php echo csrf_token(); ?>';f.appendChild(c);document.body.appendChild(f);f.submit();});});</script>
</body>
</html>