using System;
using System.Collections.Generic;

namespace Mediclash.Api
{
    [Serializable]
    public class ApiResponse<T>
    {
        public bool success;
        public string message;
        public T data;
    }

    [Serializable]
    public class ApiListResponse<T>
    {
        public bool success;
        public string message;
        public int total_data;
        public List<T> data;
    }

    [Serializable]
    public class AuthRequest
    {
        public string username;
        public string password;
        public string device_name = "unity-client";
    }

    [Serializable]
    public class AuthPayload
    {
        public PlayerData player;
        public string token;
        public string token_type;
    }

    [Serializable]
    public class PlayerData
    {
        public int id;
        public string username;
        public string display_name;
        public string status;
        public int wins;
        public int losses;
        public string last_login_at;
    }

    [Serializable]
    public class CardData
    {
        public int id;
        public string card_code;
        public string name;
        public string type;
        public int damage;
        public string effect_type;
        public int effect_value;
        public string effect_description;
        public int max_uses_per_battle;
        public int energy_cost;
        public string description;
        public bool is_active;
    }

    [Serializable]
    public class StartBattleRequest
    {
        public string mode = "story";
        public string stage_code;
        public string opponent_name;
        public int player_max_hp = 100;
        public int opponent_max_hp = 100;
    }

    [Serializable]
    public class RecordHitRequest
    {
        public int turn_number = 1;
        public string attacker_type = "player";
        public string attacker_name;
        public string target_type = "enemy";
        public string target_name;
        public string card_code;
        public string card_name;
        public int damage;
        public string effect_type;
        public int effect_value;
        public string effect_description;
        public int player_hp;
        public int opponent_hp;
        public bool is_checkpoint;
    }

    [Serializable]
    public class DisconnectRequest
    {
        public string reason = "player_disconnected";
        public int current_turn;
        public int player_hp;
        public int opponent_hp;
    }

    [Serializable]
    public class FinishBattleRequest
    {
        public string winner; // "player", "opponent", "draw", "abandoned"
        public int player_hp;
        public int opponent_hp;
    }

    [Serializable]
    public class BattleLogData
    {
        public int id;
        public int battle_id;
        public int turn_number;
        public int sequence_number;
        public string attacker_type;
        public string attacker_name;
        public string target_type;
        public string target_name;
        public string card_code;
        public string card_name;
        public int damage;
        public string effect_type;
        public int effect_value;
        public string effect_description;
        public string action_description;
        public bool is_checkpoint;
    }

    [Serializable]
    public class BattleData
    {
        public int id;
        public string battle_code;
        public string mode;
        public string stage_code;
        public int player_id;
        public string opponent_name;
        public string status;
        public string pause_reason;
        public int current_turn;
        public string active_actor;
        public int player_hp;
        public int player_max_hp;
        public int opponent_hp;
        public int opponent_max_hp;
        public string winner;
        public List<BattleLogData> logs;
    }

    [Serializable]
    public class RecordHitPayload
    {
        public BattleLogData log;
        public BattleData battle;
    }

    [Serializable]
    public class StoryAutosaveRequest
    {
        public int current_chapter = 1;
        public int current_stage = 1;
        public string stage_code = "stage_1";
        public string phase = "story"; // story, dialog, battle, reward, completed
        public string dialog_node;
        public List<string> unlocked_stages;
        public List<string> completed_stages;
    }

    [Serializable]
    public class StoryProgressData
    {
        public int id;
        public int player_id;
        public int current_chapter;
        public int current_stage;
        public string stage_code;
        public string phase;
        public string dialog_node;
        public List<string> unlocked_stages;
        public List<string> completed_stages;
        public int active_battle_id;
        public BattleData active_battle;
        public string last_saved_at;
    }
}
