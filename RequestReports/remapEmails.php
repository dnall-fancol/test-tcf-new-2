<?php

exit();

require_once('../login/loginChecker.php');
require_once('../includes/class.Users.php');

$emails = json_decode('[
  {
    "Old": "crashbrook@Rex3.com",
    "New": "crashbrook@collectfanatics.com"
  },
  {
    "Old": "NTinneny@Rex3.com",
    "New": "ntinneny@collectfanatics.com"
  },
  {
    "Old": "cmartinez@Rex3.com",
    "New": "crmartinez@collectfanatics.com"
  },
  {
    "Old": "DValle@Rex3.com",
    "New": "dvalle@collectfanatics.com"
  },
  {
    "Old": "lmicali@Rex3.com",
    "New": "lmicali@collectfanatics.com"
  },
  {
    "Old": "tlee@Rex3.com",
    "New": "tbledsoe@collectfanatics.com"
  },
  {
    "Old": "LKerlew@Rex3.com",
    "New": "lkerlew@collectfanatics.com"
  },
  {
    "Old": "lrodriguez@Rex3.com",
    "New": "lrodriguez@collectfanatics.com"
  },
  {
    "Old": "RCannata@Rex3.com",
    "New": "rcannata@collectfanatics.com"
  },
  {
    "Old": "jvelez@rex3.com",
    "New": "jvelez@collectfanatics.com"
  },
  {
    "Old": "cdotson@rex3.com",
    "New": "cdotson@collectfanatics.com"
  },
  {
    "Old": "jrocha@rex3.com",
    "New": "jrocha@collectfanatics.com"
  },
  {
    "Old": "sjeffress@Rex3.com",
    "New": "sjeffress@collectfanatics.com"
  },
  {
    "Old": "JSchaffer@Rex3.com",
    "New": "jschaffer@collectfanatics.com"
  },
  {
    "Old": "DSnodgrass@Rex3.com",
    "New": "dsnodgrass@collectfanatics.com"
  },
  {
    "Old": "kohare@Rex3.com",
    "New": "kohare@collectfanatics.com"
  },
  {
    "Old": "kpeters@Rex3.com",
    "New": "kpeters@collectfanatics.com"
  },
  {
    "Old": "VBouchereau@Rex3.com",
    "New": "vbouchereau@collectfanatics.com"
  },
  {
    "Old": "FCisneros@Rex3.com",
    "New": "fcisneros@collectfanatics.com"
  },
  {
    "Old": "cbuitrago@rex3.com",
    "New": "cbuitrago@collectfanatics.com"
  },
  {
    "Old": "acifuentes@Rex3.com",
    "New": "acifuentes@collectfanatics.com"
  },
  {
    "Old": "mcifuentes@Rex3.com",
    "New": "mcifuentes@collectfanatics.com"
  },
  {
    "Old": "ECiuculin@Rex3.com",
    "New": "eciuculin@collectfanatics.com"
  },
  {
    "Old": "AEscasena@Rex3.com",
    "New": "aescasena@collectfanatics.com"
  },
  {
    "Old": "LFontil@Rex3.com",
    "New": "lfontil@collectfanatics.com"
  },
  {
    "Old": "cgonzalez@Rex3.com",
    "New": "cgonzalez@collectfanatics.com"
  },
  {
    "Old": "alarrazabal@rex3.com",
    "New": "anlarrazabal@collectfanatics.com"
  },
  {
    "Old": "JLiu@Rex3.com",
    "New": "jliu@collectfanatics.com"
  },
  {
    "Old": "cmarrero@rex3.com",
    "New": "cmarrero@collectfanatics.com"
  },
  {
    "Old": "BMcNeal@Rex3.com",
    "New": "bmcneal@collectfanatics.com"
  },
  {
    "Old": "hmueller@Rex3.com",
    "New": "hmueller@collectfanatics.com"
  },
  {
    "Old": "CPonceleon@Rex3.com",
    "New": "cponceleon@collectfanatics.com"
  },
  {
    "Old": "VRamirez@Rex3.com",
    "New": "vramirez@collectfanatics.com"
  },
  {
    "Old": "DSantiago@Rex3.com",
    "New": "dsantiago@collectfanatics.com"
  },
  {
    "Old": "NSoberon@Rex3.com",
    "New": "nsoberon@collectfanatics.com"
  },
  {
    "Old": "TJentzsch@Rex3.com",
    "New": "tjentzsch@collectfanatics.com"
  },
  {
    "Old": "jtorres@Rex3.com",
    "New": "jtorres@collectfanatics.com"
  },
  {
    "Old": "DHenriquez@Rex3.com",
    "New": "dhenriquez@collectfanatics.com"
  },
  {
    "Old": "JDiBono@Rex3.com",
    "New": "jdibono@collectfanatics.com"
  },
  {
    "Old": "KGarcia@Rex3.com",
    "New": "kcobas@collectfanatics.com"
  },
  {
    "Old": "tcalvo@Rex3.com",
    "New": "tcalvo@collectfanatics.com"
  },
  {
    "Old": "acastillo@Rex3.com",
    "New": "adelcastillo@collectfanatics.com"
  },
  {
    "Old": "Eprevius@Rex3.com",
    "New": "eprevius@collectfanatics.com"
  },
  {
    "Old": "oborsten@rex3.com",
    "New": "oborsten@collectfanatics.com"
  },
  {
    "Old": "LCroston@Rex3.com",
    "New": "lcroston@collectfanatics.com"
  },
  {
    "Old": "foliveros@Rex3.com",
    "New": "foliveros@collectfanatics.com"
  },
  {
    "Old": "aortega@rex3.com",
    "New": "aortega@collectfanatics.com"
  },
  {
    "Old": "gortiz@rex3.com",
    "New": "gortiz@collectfanatics.com"
  },
  {
    "Old": "grojas@rex3.com",
    "New": "grojas@collectfanatics.com"
  },
  {
    "Old": "KShum@Rex3.com",
    "New": "kshum@collectfanatics.com"
  },
  {
    "Old": "msita@rex3.com",
    "New": "msita@collectfanatics.com"
  },
  {
    "Old": "rsoberon@rex3.com",
    "New": "rsoberon@collectfanatics.com"
  },
  {
    "Old": "J.Tamvakis†jtamvakis@rex3.com",
    "New": "jtamvakis@collectfanatics.com"
  },
  {
    "Old": "ctaveras@rex3.com",
    "New": "ctaveras@collectfanatics.com"
  },
  {
    "Old": "rteachout@rex3.com",
    "New": "rteachout@collectfanatics.com"
  },
  {
    "Old": "SWright@Rex3.com",
    "New": "sewright@collectfanatics.com"
  },
  {
    "Old": "mmiller@rex3.com",
    "New": "mamiller@collectfanatics.com"
  },
  {
    "Old": "dnall@rex3.com",
    "New": "dnall@collectfanatics.com"
  },
  {
    "Old": "YDelSol@Rex3.com",
    "New": "ydelsol@collectfanatics.com"
  },
  {
    "Old": "krio@rex3.com",
    "New": "krio@collectfanatics.com"
  },
  {
    "Old": "jravelo@rex3.com",
    "New": "jravelo@collectfanatics.com"
  },
  {
    "Old": "vsita@rex3.com",
    "New": "vsita@collectfanatics.com"
  }
]', true);

$usersT = new Users();

foreach ($emails as $email) {
    if (!empty($email) && is_array($email) && !empty($email['Old']) && !empty($email['New'])) {
        $usersForEmail = $usersT->fetchAllByEmail($email['Old']);

        foreach ($usersForEmail as $userForEmail) {
            if (strtolower($email['New']) !== strtolower($userForEmail->email)) {
                $userForEmail->email = $email['New'];
                $userForEmail->save();
            }
        }
    }
}