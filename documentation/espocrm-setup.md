# Настройка EspoCRM для интеграции

## 1. Необходимые поля в сущности Lead

### Базовые поля (уже есть):

- firstName (Имя)
- lastName (Фамилия)
- emailAddress (Email)
- phoneNumber (Телефон)
- description (Описание)

### Дополнительные поля для создания:

1. **Поле "source" (Источник):**

   - Тип: Список
   - Значения: Website, Phone, Referral, Social Media, Other
   - По умолчанию: Website

2. **Поле "leadScore" (Баллы лида):**

   - Тип: Число
   - Диапазон: 0-100

3. **Поле "status" (Статус):**
   - Тип: Список
   - Значения: New, Assigned, In Process, Converted, Recycled, Dead, Qualified
   - По умолчанию: New

## 2. Настройка API доступа

### 2.1 Создание пользователя для API:

1. Перейдите в **Администрирование → Пользователи**
2. Создайте нового пользователя:
   - Имя пользователя: `api_user`
   - Email: `api@yourdomain.com`
   - Роль: создайте новую или используйте стандартную
3. Сохраните пользователя

### 2.2 Генерация API ключа:

1. В профиле пользователя найдите раздел "API"
2. Нажмите "Generate New API Key"
3. Сохраните ключ в безопасном месте

### 2.3 Настройка прав доступа:

Создайте роль с правами:

3. Установите условия:

   - Условие: `fieldChanged('status')`
   - Или вручную: `{"fieldChanged": ["status"]}`

4. Настройте полезную нагрузку (payload):

```json
{
  "event": "lead.status.changed",
  "timestamp": "{{now}}",
  "data": {
    "id": "{{id}}",
    "name": "{{name}}",
    "status": "{{status}}",
    "email": "{{emailAddress}}",
    "phone": "{{phoneNumber}}",
    "source": "{{source}}",
    "leadScore": "{{leadScore}}"
  }
}
```

X-Api-Key: ваш*api*ключ
Content-Type: application/json
{
"firstName": "Иван",
"lastName": "Иванов",
"emailAddress": "ivan@example.com",
"phoneNumber": "+79161234567",
"description": "Комментарий клиента",
"source": "Website",
"leadScore": 45
}
