<?php 
namespace calendar;
class Month{
    public $day=['Lundi','Mardi','Mercredi','jeudi','vendredi','samedi','dimanche'];
    private $months=[
        1,"Janvier",
        2,"Février",
        3,"Mars",
        4,"Avril",
        5,"Mai",
        6,"Juin",
        7,"Juillet",
        8,"Août",
        9,"Septembre",
        10,"Octobre",
        11,"Novembre",
        12,"Décembre"
    ];
    public $month;
    public $year;  
    public function __construct(?int $month=null , ?int $year=null)
    {
        if($month===null || $month < 1 || $month > 12)
            {
                $month=intval(date('m'));
            }
        if($year === null){
            $year=intval(date('Y'));
        }
       
        $this->month=$month;
        $this->year=$year;
    }
    public function toString():string
    {
        $months=[
            1=>"Janvier",
            2=>"Février",
            3=>"Mars",
            4=>"Avril",
            5=>"Mai",
            6=>"Juin",
            7=>"Juillet",
            8=>"Août",
            9=>"Septembre",
            10=>"Octobre",
            11=>"Novembre",
            12=>"Décembre"
        ];
        return $months[$this->month] . ' ' . $this->year;
    }
    public function getStartingDay():\DateTime{
        return new \DateTime("{$this->year}-{$this->month}-01");
    }
   public function getWeeks(): int {
    $start = $this->getStartingDay();
    
    $end = (clone $start)->modify('+1 month -1 day');
    
  
    $firstMonday = (clone $start)->modify('last monday');
    $lastSunday = (clone $end)->modify('next sunday');
    
    
    $days = $lastSunday->getTimestamp() - $firstMonday->getTimestamp();
    
    
    $weeks = ceil($days / (60 * 60 * 24 * 7));
    
    return intval($weeks);
}
    public function withinMonth(\DateTime $date):bool{
        return $this->getStartingDay()->format('Y-m')===$date->format('Y-m'); 
    }
    public function nextMonth(): Month
    {
        $month=$this->month +1;
        $year=$this->year;
        if($month>12)
            {
                $month=1;
                $year +=1;
            }
        return new Month($month,$year);    
    }
     public function previousMonth(): Month
    {
        $month=$this->month -1;
        $year=$this->year;
        if($month<1)
            {
                $month=12;
                $year -=1;
            }
        return new Month($month,$year);    
    }
}