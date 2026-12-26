# TrackFlow Database Diagram

```mermaid
erDiagram
    users ||--o{ project_user : belongs_to
    projects ||--o{ project_user : has_members
    users ||--o{ projects : created_by
    projects ||--o{ board_columns : configures
    projects ||--o{ sprints : contains
    projects ||--o{ work_items : tracks
    projects ||--o{ bug_reports : logs
    sprints ||--o{ work_items : assigns
    work_items ||--o{ work_items : epic_children
    work_items ||--o{ item_status_histories : records
    users ||--o{ item_status_histories : changed_by
    users ||--o{ work_items : assignee_reporter_blocker
    work_items ||--o| bug_reports : created_from
    work_items ||--o{ bug_reports : related_to
    users ||--o{ bug_reports : reported_by

    users {
        bigint id PK
        string name
        string email UK
        string password
        string role
        timestamp created_at
        timestamp updated_at
    }

    projects {
        bigint id PK
        string key UK
        string name
        text objective
        int team_size
        int duration_weeks
        boolean has_external_customer
        boolean has_contract
        string criticality
        string suggested_profile
        string profile
        string status
        int next_item_number
        bigint created_by FK
    }

    project_user {
        bigint id PK
        bigint project_id FK
        bigint user_id FK
    }

    board_columns {
        bigint id PK
        bigint project_id FK
        string status
        int wip_limit
        int position
    }

    sprints {
        bigint id PK
        bigint project_id FK
        string name
        text goal
        date start_date
        date end_date
        string status
        int capacity_points
        text over_capacity_note
        timestamp started_at
        timestamp completed_at
    }

    work_items {
        bigint id PK
        bigint project_id FK
        string key UK
        bigint epic_id FK
        bigint sprint_id FK
        string type
        string title
        text description
        text acceptance_criteria
        int story_points
        string priority
        bigint assignee_id FK
        bigint reporter_id FK
        string status
        int backlog_order
        boolean needs_triage
        boolean is_blocked
        text blocked_reason
        bigint blocked_owner_id FK
        timestamp blocked_at
        timestamp status_changed_at
        timestamp started_at
        timestamp done_at
        int reopened_count
    }

    item_status_histories {
        bigint id PK
        bigint work_item_id FK
        bigint changed_by FK
        string from_status
        string to_status
        timestamp moved_at
    }

    bug_reports {
        bigint id PK
        bigint project_id FK
        bigint work_item_id FK
        bigint related_item_id FK
        bigint reported_by FK
        string title
        string severity
        string environment
        text steps
        text expected_result
        text actual_result
        string routing_flag
    }

    notifications {
        uuid id PK
        string type
        string notifiable_type
        bigint notifiable_id
        text data
        timestamp read_at
    }
```
