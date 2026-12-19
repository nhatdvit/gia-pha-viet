# ERD (bản một dòng họ)

```mermaid
erDiagram
    users |o--o| members : "liên kết hồ sơ"
    members |o--o{ families : "husband"
    members |o--o{ families : "wife"
    families ||--o{ family_children : "có con"
    members ||--o{ family_children : "là con"
    members |o--o{ events : "giỗ của"
    events ||--o{ event_participants : ""
    users ||--o{ event_participants : ""
    fund_categories ||--o{ fund_transactions : ""
    fund_transactions |o--o| fund_transactions : "đảo (reversal_of)"
    fund_transactions |o--o{ contributions : ""
    members |o--o{ contributions : ""
    categories ||--o{ posts : ""
    categories ||--o{ documents : ""
    categories ||--o{ albums : ""
    media ||--o{ documents : "file"
    albums ||--o{ album_media : ""
    media ||--o{ album_media : ""
    announcements ||--o{ announcement_reads : ""
    users ||--o{ announcement_reads : ""
    users ||--o{ activity_logs : "thực hiện"
    users ||--o{ invitations : "mời"

    users { bigint id PK
            string email UK
            string role "admin|member"
            bigint member_id FK }
    members { bigint id PK
              string full_name
              string gender
              int generation
              date birth_date
              string birth_precision
              date death_date
              string status
              bool is_in_law
              string privacy_level }
    families { bigint id PK
               bigint husband_id FK
               bigint wife_id FK
               string kind
               date start_date
               date end_date
               int sort_order }
    family_children { bigint id PK
                      bigint family_id FK
                      bigint child_id FK
                      string relation }
    fund_transactions { bigint id PK
                        string code UK
                        string type
                        bigint amount
                        string status
                        bigint reversal_of_id FK }
    events { bigint id PK
             string type
             datetime starts_at
             bool is_lunar
             int lunar_day
             int lunar_month }
```

Ví dụ tái hôn:
```
An ──families#1 (sort 1, kết thúc: mất)── Bình ── con: Cường (ruột)
An ──families#2 (sort 2)──────────────── Chi  ── con: Dũng (ruột), Em (nuôi)
```
