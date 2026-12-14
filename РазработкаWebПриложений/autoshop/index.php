<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Автомастерская</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<header>
  <h1>Автомастерская</h1>
  <button id="reset" class="ghost">Начать заново</button>
</header>
<div class="stripe" aria-hidden="true"></div>
<main>
  <section id="stats" class="stats"></section>

  <section>
    <h2>Механики</h2>
    <form id="mechForm" class="row">
      <input name="name" placeholder="Имя">
      <input name="exp" type="number" placeholder="Опыт, лет">
      <button>Добавить</button>
    </form>
    <div class="scroll"><table id="mechTable"></table></div>
  </section>

  <section>
    <h2>Заказы</h2>
    <form id="orderForm" class="row">
      <select name="title" id="svc"><option value="">Услуга…</option></select>
      <select name="brand" id="brand"><option value="">Марка…</option></select>
      <select name="model" id="model"><option value="">Модель…</option></select>
      <select name="year" id="year"><option value="">Год…</option></select>
      <select name="garage_id" id="garage"><option value="">Гараж…</option></select>
      <button>Создать</button>
    </form>
    <p id="estimate"></p>
    <div class="row">
      <input id="search" type="search" placeholder="Поиск: машина, услуга, механик, гараж">
      <label>Статус
        <select id="filter">
          <option value="all">все</option>
          <option value="active">активные</option>
          <option value="done">завершённые</option>
          <option value="cancelled">отменённые</option>
        </select>
      </label>
      <label>Сортировка
        <select id="sort">
          <option value="new">новые сверху</option>
          <option value="old">старые сверху</option>
          <option value="priceDesc">цена: по убыванию</option>
          <option value="priceAsc">цена: по возрастанию</option>
        </select>
      </label>
    </div>
    <div class="scroll"><table id="orderTable"></table></div>
  </section>

  <section>
    <h2>Гараж</h2>
    <form id="garageForm" class="row">
      <input name="name" placeholder="Название гаража">
      <input name="places" type="number" placeholder="Мест">
      <button>Добавить гараж</button>
    </form>
    <div id="garages"></div>
  </section>

  <section>
    <h2>Журнал действий</h2>
    <div class="scroll"><table id="logTable"></table></div>
  </section>
</main>

<dialog id="card">
  <div id="cardBody"></div>
  <button id="cardClose" class="ghost">Закрыть</button>
</dialog>
<p id="msg" role="status"></p>
<script src="app.js"></script>
</body>
</html>
