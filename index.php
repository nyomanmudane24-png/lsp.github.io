<?php
$conn = new mysqli("localhost","root","","finance_tracker");
if ($conn->connect_error) { die("Koneksi gagal"); }

if(isset($_POST['tambah'])){
$tanggal=$_POST['tanggal'];
$jenis=$_POST['jenis'];
$nominal=str_replace(".","",$_POST['nominal']);
$keterangan=$_POST['keterangan'];

$conn->query("INSERT INTO transaksi (tanggal,jenis,nominal,keterangan)
VALUES ('$tanggal','$jenis','$nominal','$keterangan')");
}

if(isset($_POST['update'])){
$id=$_POST['id'];
$tanggal=$_POST['tanggal'];
$jenis=$_POST['jenis'];
$nominal=str_replace(".","",$_POST['nominal']);
$keterangan=$_POST['keterangan'];

$conn->query("UPDATE transaksi SET 
tanggal='$tanggal',
jenis='$jenis',
nominal='$nominal',
keterangan='$keterangan'
WHERE id=$id");

header("Location:index.php");
}

if(isset($_GET['hapus'])){
$id=$_GET['hapus'];
$conn->query("DELETE FROM transaksi WHERE id=$id");
header("Location:index.php");
}

$edit_data=null;
if(isset($_GET['edit'])){
$id=$_GET['edit'];
$edit_data=$conn->query("SELECT * FROM transaksi WHERE id=$id")->fetch_assoc();
}

$pemasukan=$conn->query("SELECT SUM(nominal) as total FROM transaksi WHERE jenis='pemasukan'")->fetch_assoc()['total'] ?? 0;
$pengeluaran=$conn->query("SELECT SUM(nominal) as total FROM transaksi WHERE jenis='pengeluaran'")->fetch_assoc()['total'] ?? 0;

$saldo=$pemasukan-$pengeluaran;

$data=$conn->query("SELECT * FROM transaksi ORDER BY tanggal DESC");
?>

<!DOCTYPE html>
<html>
<head>
<title>Finance Tracker</title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<style>

body{
font-family:'Segoe UI',sans-serif;
background:#f4f7f6;
margin:0;
padding:30px;
}

.container{
max-width:1100px;
margin:auto;
}

h1{
text-align:center;
color:#1c7c54;
margin-bottom:20px;
}

/* SALDO */

.saldo{
background:#1c7c54;
color:white;
padding:20px;
border-radius:12px;
text-align:center;
font-size:20px;
margin-bottom:20px;
}

.saldo span{
font-size:32px;
font-weight:bold;
}

/* GRID */

.top-grid{
display:grid;
grid-template-columns:1fr 1fr;
gap:20px;
margin-bottom:20px;
}

.card{
background:white;
padding:22px;
border-radius:12px;
box-shadow:0 4px 15px rgba(0,0,0,0.08);
}

/* FORM */

label{
font-weight:600;
font-size:14px;
display:block;
margin-bottom:4px;
}

input,select{
width:100%;
padding:10px;
margin-bottom:14px;
border-radius:6px;
border:1px solid #ccc;
font-size:14px;
box-sizing:border-box;
}

button{
background:#1c7c54;
color:white;
border:none;
padding:11px;
border-radius:6px;
cursor:pointer;
width:100%;
font-weight:600;
}

button:hover{
background:#145a3d;
}

/* TABLE */

table{
width:100%;
border-collapse:collapse;
}

th,td{
padding:12px;
border-bottom:1px solid #eee;
text-align:center;
}

th{
background:#1c7c54;
color:white;
}

.action a{
text-decoration:none;
margin:0 3px;
padding:6px 10px;
border-radius:5px;
color:white;
font-size:12px;
}

.edit{background:#3498db;}
.hapus{background:#e74c3c;}

/* CHART */

canvas{
max-width:260px;
margin:auto;
display:block;
}

/* LEGEND */

.legend{
display:flex;
justify-content:space-between;
margin-top:15px;
font-weight:600;
}

.legend-item{
display:flex;
align-items:center;
gap:6px;
}

.dot{
width:12px;
height:12px;
border-radius:50%;
}

.red{background:#e74c3c;}
.green{background:#2ecc71;}

@media(max-width:800px){
.top-grid{
grid-template-columns:1fr;
}
}

</style>
</head>

<body>

<div class="container">

<h1>💰 Finance Tracker</h1>

<div class="saldo">
Saldo Saat Ini<br>
<span>Rp <?= number_format($saldo,0,",",".") ?></span>
</div>

<div class="top-grid">

<div class="card">

<form method="POST">

<input type="hidden" name="id" value="<?= $edit_data['id'] ?? '' ?>">

<label>Tanggal</label>
<input type="date" name="tanggal" required
value="<?= $edit_data['tanggal'] ?? '' ?>">

<label>Jenis</label>
<select name="jenis" required>

<option value="" disabled <?= !$edit_data ? "selected":"" ?>>Pilih jenis</option>

<option value="pemasukan"
<?= ($edit_data['jenis'] ?? '')=="pemasukan"?"selected":"" ?>>
Pemasukan
</option>

<option value="pengeluaran"
<?= ($edit_data['jenis'] ?? '')=="pengeluaran"?"selected":"" ?>>
Pengeluaran
</option>

</select>

<label>Nominal</label>
<input type="text" name="nominal" id="nominal"
value="<?= isset($edit_data['nominal']) ? number_format($edit_data['nominal'],0,",",".") : "" ?>"
required>

<label>Keterangan</label>
<input type="text" name="keterangan"
value="<?= $edit_data['keterangan'] ?? '' ?>">

<?php if($edit_data){ ?>
<button name="update">Update Transaksi</button>
<?php }else{ ?>
<button name="tambah">Tambah Transaksi</button>
<?php } ?>

</form>

</div>

<div class="card">

<h3 style="text-align:center;">Diagram Keuangan</h3>

<canvas id="chart"></canvas>

<div class="legend">

<div class="legend-item">
<div class="dot red"></div>
Pengeluaran
</div>

<div class="legend-item">
<div class="dot green"></div>
Pemasukan
</div>

</div>

</div>

</div>

<div class="card">

<h3>Daftar Transaksi</h3>

<table>

<tr>
<th>Tanggal</th>
<th>Jenis</th>
<th>Nominal</th>
<th>Keterangan</th>
<th>Aksi</th>
</tr>

<?php while($row=$data->fetch_assoc()){ ?>

<tr>

<td><?= $row['tanggal'] ?></td>

<td><?= ucfirst($row['jenis']) ?></td>

<td>Rp <?= number_format($row['nominal'],0,",",".") ?></td>

<td><?= $row['keterangan'] ?></td>

<td class="action">

<a class="edit" href="?edit=<?= $row['id'] ?>">Edit</a>

<a class="hapus"
onclick="return confirm('Hapus transaksi?')"
href="?hapus=<?= $row['id'] ?>">Hapus</a>

</td>

</tr>

<?php } ?>

</table>

</div>

</div>

<script>

let pemasukan=<?= $pemasukan ?>;
let pengeluaran=<?= $pengeluaran ?>;

const ctx=document.getElementById('chart');

new Chart(ctx,{
type:'doughnut',
data:{
labels:['Pengeluaran','Pemasukan'],
datasets:[{
data:[pengeluaran,pemasukan],
backgroundColor:['#e74c3c','#2ecc71']
}]
},
options:{
plugins:{legend:{display:false}}
}
});

const nominal=document.getElementById("nominal");

nominal.addEventListener("keyup",function(){

let angka=this.value.replace(/\./g,'');

if(!isNaN(angka)){
this.value=new Intl.NumberFormat('id-ID').format(angka);
}

});

</script>

</body>
</html>